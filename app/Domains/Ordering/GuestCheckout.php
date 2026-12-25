<?php

namespace App\Domains\Ordering;

use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use App\Events\ScreenChanged;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

/**
 * @phpstan-import-type Cart from CheckoutPricing
 */
class GuestCheckout
{
    public function __construct(
        private readonly GuestTableSessions $sessions,
        private readonly CheckoutPricing $pricing,
        private readonly CreateOrder $orders,
        private readonly QueuePrimaryTicket $tickets,
    ) {}

    /** @param Cart $cart
     * @return array<string, mixed>
     */
    public function quote(GuestSession $visit, array $cart, string $flow): array
    {
        return DB::transaction(function () use ($visit, $cart, $flow): array {
            [$outlet, $table, $lockedVisit] = $this->lockContext($visit);
            $this->authorizeNewOrder($outlet, $table, $lockedVisit);
            $summary = $this->pricing->price($outlet, $cart);
            $this->authorizeFlow($outlet, $lockedVisit, $flow, $summary['pricing']['grand_total']);

            return $this->pricing->offer((int) $lockedVisit->getKey(), $flow, $summary);
        });
    }

    /** @param Cart $cart */
    public function place(GuestSession $visit, array $cart, string $flow, string $token, string $idempotencyKey): Order
    {
        return DB::transaction(function () use ($visit, $cart, $flow, $token, $idempotencyKey): Order {
            [$outlet, $table, $lockedVisit] = $this->lockContext($visit);
            $key = hash('sha256', 'guest-order:'.$lockedVisit->getKey().':'.$idempotencyKey);
            $fingerprint = $this->pricing->digest([$flow, $cart]);
            $replayed = Order::query()->where('outlet_id', $outlet->getKey())->where('idempotency_key', $key)->first();

            if ($replayed !== null) {
                if (data_get($replayed->getAttribute('pricing_snapshot'), 'checkout_request_hash') !== $fingerprint) {
                    throw new BusinessConflict('IDEMPOTENCY_CONFLICT', 'Kunci pengiriman sudah digunakan untuk pesanan yang berbeda.');
                }

                return $replayed;
            }

            $this->authorizeNewOrder($outlet, $table, $lockedVisit);
            $original = $this->pricing->readQuote($token, (int) $lockedVisit->getKey());
            $summary = $this->pricing->price($outlet, $cart);
            $pricing = $summary['pricing'];
            $this->authorizeFlow($outlet, $lockedVisit, $flow, $pricing['grand_total']);

            if ($original['digest'] !== $this->pricing->digest([$flow, $summary]) || $original['expires'] <= now()->timestamp) {
                throw new BusinessConflict('CATALOG_CHANGED', 'Periksa dan setujui ringkasan pesanan terbaru.', [
                    'quote' => $this->pricing->offer((int) $lockedVisit->getKey(), $flow, $summary),
                ]);
            }

            $order = $this->orders->fromCheckout($outlet, $table, $flow, $summary, $key, $fingerprint, visit: $lockedVisit);

            if ($flow === 'PAY_LATER_POSTPAID') {
                $this->tickets->queue($order);
            } else {
                ScreenChanged::order($order);
            }

            return $order;
        });
    }

    /** @return array{Outlet, Table, GuestSession} */
    private function lockContext(GuestSession $visit): array
    {
        $outlet = Outlet::query()->whereKey($visit->getAttribute('outlet_id'))->lockForUpdate()->firstOrFail();
        $table = Table::query()->lockForUpdate()->findOrFail($visit->table_id);
        $lockedVisit = GuestSession::query()->whereKey($visit->getKey())->lockForUpdate()->firstOrFail();

        return [$outlet, $table, $lockedVisit];
    }

    private function authorizeNewOrder(Outlet $outlet, Table $table, GuestSession $visit): void
    {
        if (! $table->is_active || $visit->qr_version_at_scan !== (int) $table->getAttribute('qr_version')
            || ! $this->sessions->canPlaceOrders($visit)) {
            throw new BusinessConflict('TABLE_SESSION_ENDED', 'Pindai ulang QR meja untuk membuat pesanan.', status: 403);
        }

        if (! $outlet->is_service_open) {
            throw new BusinessConflict('OUTLET_PAUSED', 'Outlet sedang menjeda pesanan baru.', [
                'pause_reason' => $outlet->getAttribute('service_paused_reason'),
            ]);
        }
    }

    private function authorizeFlow(Outlet $outlet, GuestSession $visit, string $flow, int $total): void
    {
        if ($flow !== 'PAY_LATER_POSTPAID') {
            return;
        }

        if (! $outlet->getAttribute('pay_later_enabled')) {
            throw new BusinessConflict('PAY_LATER_DISABLED', 'Bayar belakangan sedang tidak tersedia.');
        }

        $limit = $outlet->getAttribute('pay_later_max_amount');

        if ($limit === null || $total > $limit) {
            throw new BusinessConflict('PAY_LATER_AMOUNT_LIMIT', 'Total melebihi batas Bayar belakangan atau batas belum diatur.');
        }

        $active = Order::query()->where('guest_session_id', $visit->getKey())
            ->where('payment_flow', $flow)->where('order_status', 'OPEN')
            ->whereIn('payment_status', ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW'])->count();

        if ($active >= (int) $outlet->getAttribute('pay_later_max_active_per_session')) {
            throw new BusinessConflict('PAY_LATER_SESSION_LIMIT', 'Lunasi salah satu tagihan terbuka sebelum memesan lagi dengan Bayar belakangan.');
        }
    }
}
