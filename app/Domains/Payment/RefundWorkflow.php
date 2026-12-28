<?php

namespace App\Domains\Payment;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditLog;
use App\Domains\Identity\AuditWriter;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Shift\DrawerOperations;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

class RefundWorkflow
{
    public function __construct(private readonly DrawerOperations $drawers, private readonly AuditWriter $audit) {}

    public function reserveRequested(Order $order, ApprovalRequest $approval, User $manager): Refund
    {
        $payload = $approval->payload;
        $payment = $order->payments()
            ->when(isset($payload['payment_public_id']), fn ($query) => $query->where('public_id', $payload['payment_public_id']),
                fn ($query) => $query->whereKey($payload['payment_id'] ?? null))
            ->firstOrFail();
        $activeDelivery = ProductionTicket::query()->where('order_id', $order->id)->where('ticket_type', 'PRIMARY')
            ->where('delivery_status', 'DELIVERING')->exists();
        if ($activeDelivery && $payment->receipt_disposition !== 'RECONCILIATION_ONLY') {
            throw new BusinessConflict('REFUND_WITHDRAWAL_REQUIRED', 'Ajukan pembatalan item agar pengantar dapat mengonfirmasi penarikan.');
        }

        return $this->reserve($order, $approval, $payment, $manager, (int) ($payload['amount'] ?? 0), false);
    }

    /** The caller holds the order lock. */
    public function reserve(Order $order, ApprovalRequest $approval, Payment $payment, User $manager, int $amount, bool $withdrawal): Refund
    {
        $capacity = $this->received($payment);
        if ($amount < 1 || $amount > $capacity - (int) $payment->refunds()->where('status', '<>', 'VOIDED')->sum('amount')) {
            throw new BusinessConflict('REFUND_QUOTA_EXCEEDED', 'Nominal refund melebihi sisa dana terverifikasi.');
        }

        $refund = $payment->refunds()->create([
            'outlet_id' => $order->outlet_id, 'order_id' => $order->id, 'approval_request_id' => $approval->id,
            'refund_method' => $payment->method === 'CASH' ? 'CASH' : 'NON_CASH',
            'amount' => $amount, 'reason' => $approval->reason,
            'status' => $withdrawal ? 'WAITING_WITHDRAWAL' : 'APPROVED_PENDING_DISBURSEMENT',
        ]);
        $this->syncSettlement($order, $payment);
        $this->audit->record($manager, 'refund.reserved', $refund, ['payment_id' => $payment->id, 'amount' => $amount, 'status' => $refund->status]);
        ScreenChanged::order($order);

        return $refund;
    }

    public function resolveWithdrawal(Order $order, ApprovalRequest $approval, User $runner, bool $withdrawn): void
    {
        $refund = Refund::query()->where('approval_request_id', $approval->id)->where('status', 'WAITING_WITHDRAWAL')->lockForUpdate()->first();
        if ($refund === null) {
            return;
        }
        $refund->update(['status' => $withdrawn ? 'APPROVED_PENDING_DISBURSEMENT' : 'VOIDED']);
        $this->syncSettlement($order, $refund->payment);
        $this->audit->record($runner, $withdrawn ? 'refund.withdrawal_confirmed' : 'refund.reservation_voided', $refund);
    }

    public function start(Outlet $outlet, Refund $refund, User $actor, string $session, string $key, ?string $shiftId): Refund
    {
        return DB::transaction(function () use ($outlet, $refund, $actor, $session, $key, $shiftId): Refund {
            [, $locked] = $this->lock($outlet, $refund);
            $reference = hash('sha256', "$locked->public_id:$actor->id:$session:$key");
            $previous = AuditLog::query()->where('subject_type', 'refunds')->where('subject_id', $locked->id)
                ->where('action', 'refund.started')->where('metadata->reference', $reference)->exists();
            if ($previous) {
                if ($locked->disbursement_reference !== $reference || $locked->cashShift?->public_id !== $shiftId) {
                    throw new BusinessConflict('REFUND_START_REPLAY', 'Identitas percobaan sudah dipakai. Muat ulang status refund.');
                }

                return $locked;
            }
            if ($locked->status !== 'APPROVED_PENDING_DISBURSEMENT') {
                throw new BusinessConflict('REFUND_NOT_READY', 'Refund belum siap dicairkan atau sudah memiliki percobaan.');
            }
            if (($locked->refund_method === 'CASH') !== ($shiftId !== null)) {
                throw new BusinessConflict('REFUND_SHIFT_INVALID', 'Pilih laci aktual hanya untuk pencairan tunai.', status: 422);
            }
            $shift = $shiftId === null ? null : $this->drawers->lock($outlet, $shiftId);
            if ($shift !== null && $shift->status !== 'OPEN') {
                throw new BusinessConflict('DRAWER_NOT_OPEN', 'Laci pencairan harus masih terbuka.');
            }
            if ($shift !== null && $locked->amount > $this->drawers->availableCash($shift)) {
                throw new BusinessConflict('DRAWER_INSUFFICIENT_CASH', 'Saldo laci tidak cukup untuk refund ini.');
            }
            abort_if($locked->payment->gateway_provider === QrisSimulation::PROVIDER && ! app()->environment('local', 'testing'), 404);
            $locked->update([
                'cash_shift_id' => $shift?->id, 'disbursement_reference' => $reference,
                'disbursed_by_user_id' => $actor->id, 'disbursement_started_at' => now(), 'status' => 'DISBURSEMENT_IN_PROGRESS',
            ]);
            $this->audit->record($actor, 'refund.started', $locked, [
                'reference' => $reference, 'terminal' => hash('sha256', $session), 'shift_id' => $shift?->id,
            ]);
            ScreenChanged::cash((int) $outlet->id);

            return $locked;
        });
    }

    public function record(Outlet $outlet, Refund $refund, User $actor, string $session, string $reference, string $outcome, string $proof, bool $review): Refund
    {
        return DB::transaction(function () use ($outlet, $refund, $actor, $session, $reference, $outcome, $proof, $review): Refund {
            [$order, $locked] = $this->lock($outlet, $refund);
            if ($locked->disbursement_reference !== $reference) {
                throw new BusinessConflict('REFUND_ATTEMPT_CHANGED', 'Percobaan pencairan telah berubah. Muat ulang status refund.');
            }
            if (! $review) {
                $ownsAttempt = $locked->disbursed_by_user_id === $actor->id
                    && AuditLog::query()->where('subject_type', 'refunds')->where('subject_id', $locked->id)->where('action', 'refund.started')
                        ->where('metadata->reference', $reference)->where('metadata->terminal', hash('sha256', $session))->exists();
                abort_unless($ownsAttempt, 403);
            }

            if ($outcome === 'COMPLETED' && $locked->status === 'COMPLETED' && $locked->proof_reference === $proof) {
                return $locked;
            }
            $required = $review && $outcome !== 'STILL_UNCERTAIN' ? 'DISBURSEMENT_NEEDS_REVIEW' : 'DISBURSEMENT_IN_PROGRESS';
            if ($locked->status !== $required) {
                throw new BusinessConflict('REFUND_ATTEMPT_CHANGED', 'Status pencairan sudah berubah. Muat ulang status refund.');
            }
            if ($locked->cash_shift_id !== null) {
                $shift = $this->drawers->lock($outlet, $locked->cashShift->public_id);
                if ($shift->status !== 'OPEN') {
                    throw new BusinessConflict('DRAWER_NOT_OPEN', 'Laci pencairan harus masih terbuka.');
                }
            }
            $changes = match ($outcome) {
                'COMPLETED' => ['status' => 'COMPLETED', 'completed_at' => now()],
                'STILL_UNCERTAIN' => ['status' => 'DISBURSEMENT_NEEDS_REVIEW'],
                'NOT_DISBURSED' => [
                    'status' => 'APPROVED_PENDING_DISBURSEMENT', 'disbursement_reference' => null,
                    'cash_shift_id' => null, 'disbursed_by_user_id' => null, 'disbursement_started_at' => null,
                ],
                default => throw new BusinessConflict('REFUND_OUTCOME_INVALID', 'Hasil pencairan tidak dikenali.', status: 422),
            };
            $locked->update(['proof_reference' => $proof, ...$changes]);
            $payment = $locked->payment;
            $this->syncSettlement($order, $payment);
            if ($outcome === 'COMPLETED' && $payment->receipt_disposition === 'RECONCILIATION_ONLY'
                && (int) $payment->refunds()->where('status', 'COMPLETED')->sum('amount') >= $this->received($payment)) {
                $payment->update(['review_resolution' => 'REFUNDED']);
                if ($order->order_status !== 'OPEN' && $order->payment_status === 'NEEDS_REVIEW'
                    && ! $order->payments()->where('status', 'NEEDS_REVIEW')
                        ->whereRaw("review_resolution IS DISTINCT FROM 'REFUNDED'")->exists()) {
                    $order->update(['payment_status' => 'UNPAID']);
                }
            }
            $this->audit->record($actor, 'refund.'.strtolower($outcome), $locked, ['reference' => $reference], $proof);
            ScreenChanged::cash((int) $outlet->id);
            ScreenChanged::order($order);

            return $locked;
        });
    }

    /** @return array{Order, Refund} */
    private function lock(Outlet $outlet, Refund $refund): array
    {
        abort_unless($outlet->id === $refund->outlet_id, 404);
        $order = Order::query()->whereKey($refund->order_id)->lockForUpdate()->firstOrFail();
        $locked = Refund::query()->whereKey($refund->id)->lockForUpdate()->firstOrFail();

        return [$order, $locked];
    }

    private function received(Payment $payment): int
    {
        if ($payment->receipt_disposition === 'RECONCILIATION_ONLY') {
            return (int) $payment->verified_received_amount;
        }

        return $payment->status === 'CONFIRMED' ? (int) ($payment->verified_received_amount ?? $payment->amount_due) : 0;
    }

    private function syncSettlement(Order $order, Payment $payment): void
    {
        if ($payment->status !== 'CONFIRMED' || $payment->receipt_disposition === 'RECONCILIATION_ONLY') {
            return;
        }
        $capacity = $this->received($payment);
        $completed = (int) $payment->refunds()->where('status', 'COMPLETED')->sum('amount');
        $committed = (int) $payment->refunds()->where('status', '<>', 'VOIDED')->sum('amount');
        $order->update(['payment_status' => match (true) {
            $completed >= $capacity => 'REFUNDED',
            $committed >= $capacity => 'REFUND_PENDING',
            default => 'PAID',
        }]);
    }
}
