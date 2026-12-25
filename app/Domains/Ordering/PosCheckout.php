<?php

namespace App\Domains\Ordering;

use App\Domains\Identity\AuditWriter;
use App\Domains\Outlet\AcceptNewOrders;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

/** @phpstan-import-type Cart from CheckoutPricing */
class PosCheckout
{
    private const PAYMENT_FLOW = 'PAY_AT_OUTLET_PREPAID';

    public function __construct(
        private readonly CheckoutPricing $pricing,
        private readonly CreateOrder $orders,
        private readonly AcceptNewOrders $service,
        private readonly AuditWriter $audit,
    ) {}

    /**
     * @param  Cart  $cart
     * @return array<string, mixed>
     */
    public function quote(Outlet $outlet, User $actor, string $tableId, array $cart): array
    {
        return DB::transaction(function () use ($outlet, $actor, $tableId, $cart): array {
            $locked = Outlet::query()->whereKey($outlet->getKey())->lockForUpdate()->firstOrFail();
            $this->service->authorize($locked);
            $table = $this->table($locked, $tableId);

            return $this->pricing->offer($this->scope($actor, $table), self::PAYMENT_FLOW, $this->pricing->price($locked, $cart));
        });
    }

    /** @param Cart $cart */
    public function place(Outlet $outlet, User $actor, string $tableId, array $cart, string $token, string $requestKey): Order
    {
        return DB::transaction(function () use ($outlet, $actor, $tableId, $cart, $token, $requestKey): Order {
            $locked = Outlet::query()->whereKey($outlet->getKey())->lockForUpdate()->firstOrFail();
            $key = hash('sha256', 'pos-order:'.$actor->id.':'.$requestKey);
            $fingerprint = $this->pricing->digest([$tableId, $cart]);
            $prior = Order::query()->where('outlet_id', $locked->id)->where('idempotency_key', $key)->first();

            if ($prior !== null) {
                if (data_get($prior->pricing_snapshot, 'checkout_request_hash') !== $fingerprint) {
                    throw new BusinessConflict('IDEMPOTENCY_CONFLICT', 'Kunci pengiriman sudah dipakai untuk pesanan yang berbeda.');
                }

                return $prior;
            }

            $this->service->authorize($locked);
            $table = $this->table($locked, $tableId);
            $scope = $this->scope($actor, $table);
            $original = $this->pricing->readQuote($token, $scope);
            $summary = $this->pricing->price($locked, $cart);

            if ($original['digest'] !== $this->pricing->digest([self::PAYMENT_FLOW, $summary]) || $original['expires'] <= now()->timestamp) {
                throw new BusinessConflict('CATALOG_CHANGED', 'Periksa dan setujui ringkasan pesanan terbaru.', [
                    'quote' => $this->pricing->offer($scope, self::PAYMENT_FLOW, $summary),
                ]);
            }

            $order = $this->orders->fromCheckout($locked, $table, self::PAYMENT_FLOW, $summary, $key, $fingerprint, actor: $actor);
            $this->audit->record($actor, 'pos.order_created', $order, ['short_code' => $order->short_code, 'table_id' => $table->getKey()]);
            ScreenChanged::order($order);

            return $order;
        });
    }

    private function table(Outlet $outlet, string $publicId): Table
    {
        return Table::query()->where('outlet_id', $outlet->id)->where('public_id', $publicId)
            ->where('is_active', true)->lockForUpdate()->firstOrFail();
    }

    private function scope(User $actor, Table $table): string
    {
        return 'pos:'.$actor->id.':'.$table->getKey();
    }
}
