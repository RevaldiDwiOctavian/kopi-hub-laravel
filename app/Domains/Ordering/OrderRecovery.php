<?php

namespace App\Domains\Ordering;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditLog;
use App\Domains\Identity\AuditWriter;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Outlet\AcceptNewOrders;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

/** @phpstan-import-type Cart from CheckoutPricing */
class OrderRecovery
{
    private const FLOW = 'PAY_AT_OUTLET_PREPAID';

    private const REORDER = 'EXPIRED_REORDER';

    private const CORRECTION = 'CANCELLED_CORRECTION';

    private const PAID_CORRECTION = 'PAID_PRICE_INCREASE';

    public function __construct(
        private readonly CheckoutPricing $pricing,
        private readonly CreateOrder $orders,
        private readonly AcceptNewOrders $service,
        private readonly GuestTableSessions $sessions,
        private readonly AuditWriter $audit,
    ) {}

    public function canCancel(Order $order): bool
    {
        return $order->payment_flow === self::FLOW && $order->order_status === 'OPEN'
            && $order->payment_status === 'UNPAID' && $order->payment_expires_at?->isFuture() === true
            && $order->guest_session_id !== null && ! $this->blocksRecovery($order);
    }

    public function cancel(Order $source): void
    {
        DB::transaction(function () use ($source): void {
            $order = Order::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();

            if ($this->cancelledByGuest($order)) {
                return;
            }

            if (! $this->canCancel($order)) {
                throw new BusinessConflict('ORDER_CANNOT_CANCEL', 'Pesanan ini tidak dapat dibatalkan sendiri. Periksa status pembayaran dan tenggat.');
            }

            $order->update(['order_status' => 'CANCELLED', 'closed_at' => now()]);
            $this->audit->guest((int) $order->outlet_id, 'guest.order_cancelled_for_correction', $order,
                ['guest_session_id' => $order->guest_session_id]);
            ScreenChanged::order($order);
        });
    }

    public function canRecover(Order $order, bool $guest): bool
    {
        $reason = $this->reason($order, $guest);

        return $reason === self::PAID_CORRECTION ? $order->payment_status === 'REFUNDED'
            : $reason !== null && $order->payment_status === 'UNPAID' && ! $this->blocksRecovery($order);
    }

    public function replacement(Order $order, bool $guest): ?Order
    {
        $reason = $this->reason($order, $guest);

        return $reason === null ? null : Order::query()->where('outlet_id', $order->outlet_id)
            ->where('replaced_from_order_id', $order->getKey())->where('replacement_reason', $reason)->first();
    }

    /** @return list<array<string, mixed>> */
    public function draft(Order $order): array
    {
        $approval = $this->paidCorrection($order);
        $patch = $approval?->payload['correction'] ?? [];

        return array_values($order->items()->with('product')
            ->when($approval !== null, fn ($items) => $items->whereIn('id', array_column($approval->payload['cancellation_items'], 'item_id')),
                fn ($items) => $items->where('item_status', 'ACTIVE'))->orderBy('id')->get()
            ->map(fn (OrderItem $item) => [
                'productId' => $item->product->public_id,
                'name' => $item->product_name_snapshot,
                'quantity' => $item->quantity,
                'notes' => ($patch['item'] ?? null) === $item->id ? ($patch['notes'] ?? '') : ($item->notes ?? ''),
                'options' => array_map(fn (array $option) => [
                    'id' => (string) ($option['id'] ?? ''),
                    'name' => (string) ($option['name'] ?? ''),
                ], ($patch['item'] ?? null) === $item->id ? $patch['line']['modifiers_snapshot'] : $item->modifiers_snapshot),
                'unitPrice' => $item->unit_base_price + $item->modifiers_total_per_unit,
            ])->all());
    }

    /**
     * @param  Cart  $cart
     * @return array{replacement_id: ?string, quote: ?array<string, mixed>}
     */
    public function recover(Order $source, array $cart, ?GuestSession $visit, ?User $actor, ?string $token = null, ?string $key = null): array
    {
        return DB::transaction(function () use ($source, $cart, $visit, $actor, $token, $key): array {
            $outlet = Outlet::query()->whereKey($source->outlet_id)->lockForUpdate()->firstOrFail();
            $order = Order::query()->whereKey($source->getKey())->lockForUpdate()->firstOrFail();
            $reason = $this->reason($order, $actor === null);

            if ($reason === null) {
                throw new BusinessConflict('ORDER_CANNOT_RECOVER', 'Pesanan ini tidak dapat dipesan ulang atau diperbaiki.');
            }

            $existing = $this->replacement($order, $actor === null);

            if ($existing !== null) {
                return ['replacement_id' => (string) $existing->public_id, 'quote' => null];
            }

            if (! $this->canRecover($order, $actor === null)) {
                throw new BusinessConflict('ORDER_RECOVERY_PAYMENT_BLOCKED', 'Periksa pembayaran pada pesanan asal sebelum membuat pengganti.');
            }

            $this->service->authorize($outlet);
            $table = Table::query()->whereKey($order->table_id)->where('outlet_id', $outlet->id)->lockForUpdate()->firstOrFail();

            if (! $table->is_active) {
                throw new BusinessConflict('TABLE_UNAVAILABLE', 'Meja pesanan asal tidak aktif.');
            }

            if ($actor === null) {
                $visit = $visit === null ? null : GuestSession::query()->whereKey($visit->getKey())->lockForUpdate()->first();

                if ($visit === null || $visit->table_id !== $table->getKey() || ! $this->sessions->canPlaceOrders($visit)
                    || $visit->qr_version_at_scan !== (int) $table->getAttribute('qr_version')) {
                    throw new BusinessConflict('TABLE_SESSION_ENDED', 'Pindai QR aktif meja pesanan asal sebelum membuat pengganti.', status: 403);
                }
            }

            $scope = 'recovery:'.$order->getKey().':'.($actor === null ? 'guest:'.$visit->getKey() : 'pos:'.$actor->id);
            $original = $token === null ? null : $this->pricing->readQuote($token, $scope);
            $summary = $this->pricing->price($outlet, $cart);

            if ($original === null) {
                return ['replacement_id' => null, 'quote' => $this->pricing->offer($scope, self::FLOW, $summary)];
            }

            if ($original['digest'] !== $this->pricing->digest([self::FLOW, $summary]) || $original['expires'] <= now()->timestamp) {
                throw new BusinessConflict('CATALOG_CHANGED', 'Periksa dan setujui ringkasan pengganti terbaru.', [
                    'quote' => $this->pricing->offer($scope, self::FLOW, $summary),
                ]);
            }

            $replacement = $this->orders->fromCheckout(
                $outlet, $table, self::FLOW, $summary, hash('sha256', 'recovery:'.$order->getKey().':'.$key),
                $this->pricing->digest([$order->getKey(), $cart]), visit: $visit, actor: $actor, source: $order, replacementReason: $reason,
            );
            $metadata = ['source_order_id' => $order->getKey(), 'replacement_reason' => $reason];

            if ($actor === null) {
                $this->audit->guest((int) $outlet->id, 'order.replacement_created', $replacement, $metadata);
            } else {
                $this->audit->record($actor, 'order.replacement_created', $replacement, $metadata);
            }

            ScreenChanged::order($order);
            ScreenChanged::order($replacement);

            return ['replacement_id' => (string) $replacement->public_id, 'quote' => null];
        });
    }

    private function reason(Order $order, bool $guest): ?string
    {
        if ($this->paidCorrection($order) !== null) {
            return self::PAID_CORRECTION;
        }
        if ($order->payment_flow !== self::FLOW) {
            return null;
        }

        return match (true) {
            $order->order_status === 'EXPIRED' => self::REORDER,
            $guest && $this->cancelledByGuest($order) => self::CORRECTION,
            default => null,
        };
    }

    private function paidCorrection(Order $order): ?ApprovalRequest
    {
        return $order->order_status === 'CANCELLED' && in_array($order->payment_status, ['REFUND_PENDING', 'REFUNDED'], true)
            ? ApprovalRequest::query()->where('order_id', $order->id)->where('request_type', 'TICKET_CORRECTION')
                ->where('status', 'APPROVED')->where('payload->replace_after_refund', true)
                ->where('payload->cancellation_outcome', 'APPLIED')->first()
            : null;
    }

    private function cancelledByGuest(Order $order): bool
    {
        return $order->order_status === 'CANCELLED' && AuditLog::query()->where('outlet_id', $order->outlet_id)
            ->where('subject_type', 'orders')->where('subject_id', $order->getKey())
            ->where('action', 'guest.order_cancelled_for_correction')->exists();
    }

    private function blocksRecovery(Order $order): bool
    {
        return $order->payments()->where(function ($query): void {
            $query->whereIn('status', ['PENDING', 'IN_PROGRESS', 'NEEDS_REVIEW', 'CONFIRMED'])
                ->orWhere('verified_received_amount', '>', 0);
        })->exists() || ProductionTicket::query()->where('order_id', $order->getKey())->exists();
    }
}
