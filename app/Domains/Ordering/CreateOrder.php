<?php

namespace App\Domains\Ordering;

use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use App\Models\User;
use App\Support\BusinessConflict;

/** @phpstan-import-type Summary from CheckoutPricing */
class CreateOrder
{
    public function __construct(private readonly ShortOrderCode $codes) {}

    /** @param Summary $summary */
    public function fromCheckout(
        Outlet $outlet,
        Table $table,
        string $flow,
        array $summary,
        string $idempotencyKey,
        string $fingerprint,
        ?GuestSession $visit = null,
        ?User $actor = null,
        ?Order $source = null,
        ?string $replacementReason = null,
    ): Order {
        $pricing = $summary['pricing'];
        $key = $idempotencyKey;
        $now = now();
        $deadline = null;

        if ($flow === 'PAY_AT_OUTLET_PREPAID') {
            $deadline = $now->copy()->addMinutes($outlet->paymentWindowMinutesAt($now));
        }

        $order = Order::query()->create([
            ...$pricing,
            'outlet_id' => $outlet->getKey(),
            'table_id' => $table->getKey(),
            'guest_session_id' => $visit?->getKey() ?? $source?->guest_session_id,
            'created_by_user_id' => $actor?->id,
            'payment_flow' => $flow,
            'pricing_config_version' => $summary['configuration']['version'],
            'pricing_snapshot' => [...$summary['configuration'], ...$pricing, 'checkout_request_hash' => $fingerprint],
            'short_code' => $this->uniqueCode($outlet),
            'idempotency_key' => $key,
            'replaced_from_order_id' => $source?->getKey(),
            'replacement_reason' => $replacementReason,
            'placed_at' => $now,
            'payment_expires_at' => $deadline,
        ]);

        foreach ($summary['items'] as $line) {
            $order->items()->create([
                'product_id' => $line['id'],
                'product_name_snapshot' => $line['name'],
                'unit_base_price' => $line['base_price'],
                'modifiers_total_per_unit' => $line['modifiers_total'],
                'line_total' => $line['line_total'],
                'quantity' => $line['quantity'],
                'notes' => $line['notes'],
                'modifiers_snapshot' => $line['options'],
            ]);
        }

        return $order;
    }

    private function uniqueCode(Outlet $outlet): string
    {
        for ($attempt = 0; $attempt < 12; $attempt++) {
            $code = $this->codes->generate();

            if (! Order::query()->where('outlet_id', $outlet->getKey())->where('order_status', 'OPEN')->where('short_code', $code)->exists()) {
                return $code;
            }
        }

        throw new BusinessConflict('ORDER_CODE_UNAVAILABLE', 'Kode pesanan belum dapat dibuat. Coba kirim lagi.', status: 503);
    }
}
