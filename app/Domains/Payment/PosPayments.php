<?php

namespace App\Domains\Payment;

use App\Domains\Identity\AuditWriter;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Shift\CashDrawerShift;
use App\Domains\Shift\DrawerOperations;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

class PosPayments
{
    public const METHODS = ['CASH', 'EDC_DEBIT', 'EDC_CREDIT', 'STATIC_QRIS_POS'];

    public function __construct(
        private readonly DrawerOperations $drawers,
        private readonly IssueReceipt $receipts,
        private readonly QueuePrimaryTicket $tickets,
        private readonly AuditWriter $audit,
    ) {}

    /** @return array<string, mixed> */
    public function start(Outlet $outlet, Order $order, User $actor, string $session, string $key, string $method, ?string $shiftId): array
    {
        return DB::transaction(function () use ($outlet, $order, $actor, $session, $key, $method, $shiftId): array {
            $order = $this->lockOrder($outlet, $order);
            $key = hash('sha256', $this->sessionReference($actor, $session).':'.$key);
            $attempt = $order->payments()->whereIn('method', self::METHODS)->where('idempotency_key', $key)->first();

            if ($attempt !== null) {
                if ($attempt->method !== $method || $attempt->cashShift?->public_id !== $shiftId) {
                    throw new BusinessConflict('IDEMPOTENCY_CONFLICT', 'Kunci pengiriman sudah dipakai untuk metode atau laci yang berbeda.');
                }

                return $this->details($attempt, $order, $actor, $session, collect: true);
            }

            $accepted = $order->payments()->where('status', 'CONFIRMED')->first();

            if ($accepted !== null) {
                return $this->details($accepted, $order, $actor, $session);
            }

            $active = $this->activeAttempt($order);

            if ($active !== null) {
                if ($active->status === 'IN_PROGRESS' && $order->order_status === 'OPEN' && $order->payment_status === 'IN_PROGRESS'
                    && $this->deadlinePassed($order) && ! $this->owns($active, $actor, $session)) {
                    $active->update(['status' => 'NEEDS_REVIEW']);
                    $order->update(['payment_status' => 'NEEDS_REVIEW']);
                    $this->audit->record($actor, 'pos.payment_review_required', $active,
                        ['order_id' => $order->getKey(), 'cause' => 'DEADLINE_REACHED_WITH_UNCERTAIN_RESULT']);
                    ScreenChanged::order($order);
                }

                return $this->details($active, $order, $actor, $session);
            }

            if ($order->order_status !== 'OPEN' || $order->payment_status !== 'UNPAID') {
                throw new BusinessConflict('ORDER_NOT_COLLECTIBLE', 'Pesanan tidak dapat ditagih dalam status ini.');
            }

            if ($order->payment_flow === 'PAY_LATER_POSTPAID' && ProductionTicket::query()->where('order_id', $order->id)
                ->where('ticket_type', 'PRIMARY')->whereNotNull('pending_cancellation_approval_id')->exists()) {
                throw new BusinessConflict('TICKET_WITHDRAWAL_PENDING', 'Tunggu hasil penarikan sebelum menerima pembayaran.');
            }

            $shift = $method === 'CASH' && $shiftId !== null ? $this->drawers->lock($outlet, $shiftId) : null;

            if ($method === 'CASH') {
                $this->requireOpenDrawer($shift);
            }

            $startedAt = now();

            if ($order->payment_flow === 'PAY_AT_OUTLET_PREPAID' && ($order->payment_expires_at === null
                || $order->payment_expires_at->lessThanOrEqualTo($startedAt))) {
                throw new BusinessConflict('PAYMENT_DEADLINE_REACHED', 'Tenggat pembayaran sudah habis. Jangan menerima dana.');
            }

            $attempt = $order->payments()->create([
                'outlet_id' => $outlet->id,
                'cash_shift_id' => $shift?->getKey(),
                'method' => $method,
                'status' => 'IN_PROGRESS',
                'amount_due' => $order->grand_total,
                'idempotency_key' => $key,
                'pos_session_reference' => $this->sessionReference($actor, $session),
                'started_by_user_id' => $actor->id,
                'initiated_at' => $startedAt,
            ]);
            $order->update(['payment_status' => 'IN_PROGRESS']);
            $this->audit->record($actor, 'pos.payment_started', $attempt, [
                'order_id' => $order->getKey(), 'method' => $method, 'cash_shift_id' => $shift?->getKey(),
            ]);
            ScreenChanged::order($order);

            return $this->details($attempt, $order, $actor, $session, collect: true);
        });
    }

    /** @return array<string, mixed> */
    public function confirm(Outlet $outlet, Order $order, User $actor, string $session, string $attemptId, string $method, int $tendered, ?string $proof): array
    {
        return DB::transaction(function () use ($outlet, $order, $actor, $session, $attemptId, $method, $tendered, $proof): array {
            $order = $this->lockOrder($outlet, $order);
            $attempt = $order->payments()->whereIn('method', self::METHODS)->where('public_id', $attemptId)->firstOrFail();

            if ($attempt->status === 'CONFIRMED') {
                if ($attempt->method !== $method || $attempt->amount_tendered !== $tendered || $attempt->external_proof_ref !== $proof) {
                    throw new BusinessConflict('PAYMENT_ALREADY_CONFIRMED', 'Pembayaran sudah tercatat dengan rincian yang berbeda.');
                }

                return $this->details($attempt, $order, $actor, $session);
            }

            if (! $this->owns($attempt, $actor, $session)) {
                throw new BusinessConflict('PAYMENT_OTHER_TERMINAL', 'Hanya sesi POS yang memulai pembayaran dapat mengonfirmasi penerimaan.');
            }

            if ($attempt->status !== 'IN_PROGRESS' || $order->order_status !== 'OPEN' || $order->payment_status !== 'IN_PROGRESS'
                || ($order->payment_flow === 'PAY_AT_OUTLET_PREPAID' && ($order->payment_expires_at === null
                    || ! $attempt->getAttribute('initiated_at')->lessThan($order->payment_expires_at)))) {
                throw new BusinessConflict('PAYMENT_REVIEW_REQUIRED', 'Status pembayaran perlu diperiksa. Jangan menerima dana lagi.');
            }

            if ($attempt->method !== $method || $attempt->amount_due !== $order->grand_total) {
                throw new BusinessConflict('PAYMENT_DETAILS_CHANGED', 'Metode atau nilai pesanan berbeda dari percobaan awal.');
            }

            $this->settle($outlet, $order, $attempt, $actor, $tendered, $proof);

            return $this->details($attempt, $order, $actor, $session);
        });
    }

    /**
     * Called while the order is locked by confirmation or review.
     *
     * @param  array<string, mixed>  $review
     */
    public function settle(Outlet $outlet, Order $order, Payment $attempt, User $actor, int $tendered, ?string $proof, array $review = []): void
    {
        $cash = $attempt->method === 'CASH';
        $due = (int) $attempt->amount_due;

        if (($cash && $tendered < $due) || (! $cash && $tendered !== $due)) {
            $message = $cash ? 'Uang diterima harus mencukupi tagihan.' : 'Nominal nontunai harus sama dengan tagihan.';
            throw new BusinessConflict('PAYMENT_AMOUNT_INVALID', $message, ['errors' => ['amount_tendered' => [$message]]], 422);
        }

        if ($cash) {
            $shiftId = $attempt->cashShift?->public_id;
            $this->requireOpenDrawer($shiftId === null ? null : $this->drawers->lock($outlet, $shiftId));
        }

        $attempt->update([
            'status' => 'CONFIRMED', 'confirmed_by_user_id' => $actor->id, 'confirmed_at' => now(),
            'amount_tendered' => $tendered, 'change_amount' => $cash ? $tendered - $due : 0,
            ...$review,
            'external_proof_ref' => $proof, 'verified_received_amount' => $due, 'receipt_disposition' => 'ORDER_SETTLEMENT',
        ]);
        $order->update(['payment_status' => 'PAID']);
        $this->receipts->issue($order, $attempt);

        if ($order->payment_flow === 'PAY_AT_OUTLET_PREPAID') {
            $this->tickets->queue($order);
        } else {
            if (ProductionTicket::query()->where('order_id', $order->getKey())->where('ticket_type', 'PRIMARY')
                ->where('delivery_status', 'DELIVERED')->exists()) {
                $order->update(['order_status' => 'COMPLETED', 'closed_at' => now()]);
            }

            ScreenChanged::order($order);
        }

        $this->audit->record($actor, 'pos.payment_confirmed', $attempt, [
            'order_id' => $order->getKey(), 'cash_shift_id' => $attempt->cash_shift_id,
            'amount' => $due, 'change' => $attempt->change_amount,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function current(Order $order, User $actor, string $session): ?array
    {
        if ($order->payment_flow === 'QRIS_PREPAID') {
            return null;
        }

        $payment = $order->payments()->whereIn('method', self::METHODS)->where('status', 'NEEDS_REVIEW')
            ->orderByRaw('review_resolution IS NOT NULL')->orderByDesc('id')->first()
            ?? $order->payments()->whereIn('method', self::METHODS)->where('status', 'CONFIRMED')->first()
            ?? $this->activeAttempt($order);

        return $payment === null ? null : $this->details($payment, $order, $actor, $session);
    }

    private function lockOrder(Outlet $outlet, Order $order): Order
    {
        $locked = Order::query()->where('outlet_id', $outlet->id)->whereKey($order->getKey())->lockForUpdate()->firstOrFail();

        if (! in_array($locked->payment_flow, ['PAY_AT_OUTLET_PREPAID', 'PAY_LATER_POSTPAID'], true)) {
            throw new BusinessConflict('POS_PAYMENT_UNAVAILABLE', 'Pesanan ini tidak dapat dibayar melalui POS.');
        }

        return $locked;
    }

    private function activeAttempt(Order $order): ?Payment
    {
        return $order->payments()->whereIn('method', self::METHODS)->whereIn('status', ['IN_PROGRESS', 'NEEDS_REVIEW'])
            ->whereRaw("receipt_disposition IS DISTINCT FROM 'RECONCILIATION_ONLY'")->first();
    }

    private function deadlinePassed(Order $order): bool
    {
        return $order->payment_flow === 'PAY_AT_OUTLET_PREPAID' && $order->payment_expires_at !== null
            && $order->payment_expires_at->lessThanOrEqualTo(now());
    }

    private function requireOpenDrawer(?CashDrawerShift $shift): void
    {
        if ($shift === null || $shift->status !== 'OPEN') {
            throw new BusinessConflict('DRAWER_NOT_OPEN', 'Gunakan laci aktif yang terikat pada penerimaan tunai.');
        }
    }

    private function sessionReference(User $actor, string $session): string
    {
        return hash('sha256', 'pos-payment:'.$actor->id.':'.$session);
    }

    private function owns(Payment $payment, User $actor, string $session): bool
    {
        return $payment->started_by_user_id === $actor->id
            && $payment->pos_session_reference === $this->sessionReference($actor, $session);
    }

    /** @return array<string, mixed> */
    private function details(Payment $payment, Order $order, User $actor, string $session, bool $collect = false): array
    {
        $canConfirm = $this->owns($payment, $actor, $session) && $payment->status === 'IN_PROGRESS'
            && $order->order_status === 'OPEN' && $order->payment_status === 'IN_PROGRESS';
        $receipt = $payment->status === 'CONFIRMED' ? $payment->receipt : null;

        return [
            'attempt_public_id' => $payment->public_id,
            'status' => ! $canConfirm && $payment->status === 'IN_PROGRESS' && $this->deadlinePassed($order)
                ? 'NEEDS_REVIEW' : $payment->status,
            'method' => $payment->method,
            'drawer_code' => $payment->cashShift?->drawer_code,
            'amount_due' => $payment->amount_due,
            'amount_tendered' => $payment->amount_tendered,
            'change_amount' => $payment->change_amount,
            'receipt_public_id' => $receipt?->public_id,
            'receipt_number' => $receipt?->receipt_number,
            'review_resolution' => $payment->review_resolution,
            'can_collect' => $collect && $canConfirm && ! $this->deadlinePassed($order),
            'can_confirm' => $canConfirm,
        ];
    }
}
