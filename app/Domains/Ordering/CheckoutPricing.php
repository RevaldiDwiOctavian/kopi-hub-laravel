<?php

namespace App\Domains\Ordering;

use App\Domains\Catalog\ItemAvailabilityChecker;
use App\Domains\Catalog\Product;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\OutletPricingVersion;
use App\Support\BusinessConflict;
use App\Support\Money;
use App\Support\Rounding;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use JsonException;
use OverflowException;

/**
 * @phpstan-type Cart list<array{product_id: string, quantity: int, notes: ?string, modifier_option_ids: list<string>}>
 * @phpstan-type Summary array{
 *     items: list<array{id: int, product_id: string, name: string, base_price: int, modifiers_total: int, line_total: int, quantity: int, notes: ?string, options: list<array{id: string, name: string, price_delta: int}>}>,
 *     configuration: array{version: int, tax_rate_bps: int, service_charge_bps: int, tax_includes_service: bool, rounding_mode: string},
 *     pricing: array{subtotal: int, service_charge: int, tax_amount: int, rounding_adjustment: int, grand_total: int}
 * }
 */
class CheckoutPricing
{
    public function __construct(private readonly ItemAvailabilityChecker $availability) {}

    /**
     * @param  Cart  $cart
     * @return array{
     *     items: list<array{id: int, product_id: string, name: string, base_price: int, modifiers_total: int, line_total: int, quantity: int, notes: ?string, options: list<array{id: string, name: string, price_delta: int}>}>,
     *     configuration: array{version: int, tax_rate_bps: int, service_charge_bps: int, tax_includes_service: bool, rounding_mode: string},
     *     pricing: array{subtotal: int, service_charge: int, tax_amount: int, rounding_adjustment: int, grand_total: int}
     * }
     */
    public function price(Outlet $outlet, array $cart): array
    {
        $config = OutletPricingVersion::query()->where('outlet_id', $outlet->getKey())
            ->where('version', $outlet->getAttribute('pricing_config_version'))->first();

        if ($config === null) {
            throw new BusinessConflict('PRICING_UNAVAILABLE', 'Outlet belum memiliki konfigurasi harga.', status: 503);
        }

        $products = Product::query()->where('outlet_id', $outlet->getKey())->whereIn('public_id', array_column($cart, 'product_id'))
            ->with(['category', 'modifierGroups.options'])->get()->keyBy('public_id');
        $items = [];
        $changes = [];
        $subtotal = new Money(0);

        try {
            foreach ($cart as $index => $line) {
                $product = $products->get($line['product_id']);
                $optionIds = array_map(intval(...), $line['modifier_option_ids']);

                if ($product === null || array_map(strval(...), $optionIds) !== $line['modifier_option_ids']
                    || ! $this->availability->allows($product, $optionIds)) {
                    $changes[] = [
                        'line' => $index,
                        'product_id' => $line['product_id'],
                        'name' => $product?->getAttribute('name'),
                        'reason' => 'ITEM_OR_OPTIONS_UNAVAILABLE',
                    ];

                    continue;
                }

                $options = [];
                $modifiers = new Money(0);
                $eligible = $product->modifierGroups->flatMap(fn ($group) => $group->options)->keyBy('id');

                foreach ($line['modifier_option_ids'] as $optionId) {
                    $option = $eligible->get($optionId);
                    $delta = (int) $option->getAttribute('price_delta');
                    $modifiers = $modifiers->plus(new Money($delta));
                    $options[] = ['id' => $optionId, 'name' => (string) $option->getAttribute('name'), 'price_delta' => $delta];
                }

                $basePrice = (int) $product->getAttribute('base_price');
                $unit = (new Money($basePrice))->plus($modifiers);

                if ($unit->rupiah < 0) {
                    $changes[] = ['line' => $index, 'product_id' => $line['product_id'], 'name' => $product->getAttribute('name'), 'reason' => 'INVALID_ITEM_PRICE'];

                    continue;
                }

                $lineTotal = $unit->times($line['quantity']);
                $subtotal = $subtotal->plus($lineTotal);
                $items[] = [
                    'id' => (int) $product->getKey(),
                    'product_id' => $line['product_id'],
                    'name' => (string) $product->getAttribute('name'),
                    'base_price' => $basePrice,
                    'modifiers_total' => $modifiers->rupiah,
                    'line_total' => $lineTotal->rupiah,
                    'quantity' => $line['quantity'],
                    'notes' => $line['notes'],
                    'options' => $options,
                ];
            }

            if ($changes !== []) {
                throw new BusinessConflict('CATALOG_CHANGED', 'Periksa pilihan yang berubah sebelum melanjutkan.', ['changes' => $changes]);
            }

            $configuration = [
                'version' => (int) $config->getAttribute('version'),
                'tax_rate_bps' => (int) $config->getAttribute('tax_rate_bps'),
                'service_charge_bps' => (int) $config->getAttribute('service_charge_bps'),
                'tax_includes_service' => (bool) $config->getAttribute('tax_includes_service'),
                'rounding_mode' => (string) $config->getAttribute('rounding_mode'),
            ];
            $price = PriceBreakdown::calculate($subtotal, $configuration['service_charge_bps'], $configuration['tax_rate_bps'],
                $configuration['tax_includes_service'], Rounding::from($configuration['rounding_mode']));
        } catch (OverflowException) {
            throw new BusinessConflict('INVALID_ORDER_TOTAL', 'Jumlah pesanan melebihi batas perhitungan.');
        }

        return ['items' => $items, 'configuration' => $configuration, 'pricing' => [
            'subtotal' => $price->subtotal->rupiah,
            'service_charge' => $price->serviceCharge->rupiah,
            'tax_amount' => $price->tax->rupiah,
            'rounding_adjustment' => $price->roundingAdjustment->rupiah,
            'grand_total' => $price->total->rupiah,
        ]];
    }

    /**
     * @param  array{items: list<array<string, mixed>>, configuration: array<string, mixed>, pricing: array<string, int>}  $summary
     * @return array<string, mixed>
     */
    public function offer(int|string $scope, string $flow, array $summary): array
    {
        $expires = now()->addMinutes(5);

        return [
            'quote_token' => Crypt::encryptString(json_encode([
                'purpose' => 'guest-order-quote',
                'visit' => $scope,
                'digest' => $this->digest([$flow, $summary]),
                'expires' => $expires->timestamp,
            ], JSON_THROW_ON_ERROR)),
            'expires_at' => $expires->toIso8601String(),
            'items' => array_map(function (array $line): array {
                unset($line['id']);

                return $line;
            }, $summary['items']),
            'pricing' => $summary['pricing'],
        ];
    }

    /** @return array{digest: string, expires: int} */
    public function readQuote(string $token, int|string $scope): array
    {
        try {
            $quote = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);

            if (is_array($quote) && ($quote['purpose'] ?? null) === 'guest-order-quote' && ($quote['visit'] ?? null) === $scope
                && is_string($quote['digest'] ?? null) && is_int($quote['expires'] ?? null)) {
                return ['digest' => $quote['digest'], 'expires' => $quote['expires']];
            }
        } catch (DecryptException|JsonException) {
            // Invalid values always require a fresh quote, without exposing the reason.
        }

        throw new BusinessConflict('QUOTE_INVALID', 'Buka ulang ringkasan pesanan sebelum mengirim.', status: 422);
    }

    /** @param array<array-key, mixed> $data */
    public function digest(array $data): string
    {
        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }
}
