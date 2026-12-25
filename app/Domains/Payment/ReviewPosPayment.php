<?php

namespace App\Domains\Payment;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditLog;
use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Shift\DrawerOperations;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReviewPosPayment
{
    public const DECISIONS = ['STILL_UNCERTAIN', 'CONFIRMED_PAID', 'RELEASED_UNPAID', 'REFUND_REQUIRED'];

    public function __construct(
        private readonly DrawerOperations $drawers,
        private readonly PosPayments $payments,
        private readonly AuditWriter $audit,
    ) {}

    /** @return array<string, mixed> */
    public function resolve(
        Outlet $outlet,
        Order $order,
        User $actor,
        string $attemptId,
        string $decision,
        string $evidence,
        ?int $received,
        ?CarbonImmutable $receivedAt,
        ?string $proof,
        string $requestKey,
    ): array {
        return DB::transaction(function () use ($outlet, $order, $actor, $attemptId, $decision, $evidence, $received, $receivedAt, $proof, $requestKey): array {
            $order = Order::query()->where('outlet_id', $outlet->id)->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $attempt = $order->payments()->whereIn('method', PosPayments::METHODS)->where('public_id', $attemptId)->firstOrFail();
            $requestKey = hash('sha256', $actor->id.':'.$requestKey);
            $evidenceHash = hash('sha256', json_encode([$decision, $evidence, $received, $receivedAt?->utc()->toIso8601String(), $proof], JSON_THROW_ON_ERROR));
            $prior = AuditLog::query()->where('outlet_id', $outlet->id)->where('subject_type', 'payments')->where('subject_id', $attempt->id)
                ->where('action', 'pos.payment_reviewed')->where('metadata->request_key', $requestKey)->first();

            if ($prior !== null) {
                if (data_get($prior->metadata, 'evidence_hash') !== $evidenceHash) {
                    throw new BusinessConflict('IDEMPOTENCY_CONFLICT', 'Kunci pemeriksaan sudah dipakai untuk keputusan atau bukti yang berbeda.');
                }

                return $this->result($order, $attempt);
            }

            $deadlineReached = $order->payment_flow === 'PAY_AT_OUTLET_PREPAID' && $order->payment_expires_at !== null
                && $order->payment_expires_at->lessThanOrEqualTo(now());
            $canMark = $attempt->status === 'IN_PROGRESS' && ($decision === 'STILL_UNCERTAIN' || $deadlineReached);

            if ((! $canMark && $attempt->status !== 'NEEDS_REVIEW') || $attempt->review_resolution !== null) {
                throw new BusinessConflict('REVIEW_ALREADY_RESOLVED', 'Percobaan ini tidak lagi menunggu pemeriksaan.');
            }

            if ($receivedAt !== null && ($receivedAt->isFuture() || $receivedAt->lessThan($attempt->getAttribute('initiated_at')))) {
                throw new BusinessConflict('RECEIPT_TIME_INVALID', 'Waktu penerimaan harus berada antara waktu mulai dan waktu server.');
            }

            if ($attempt->method === 'CASH') {
                $shiftId = $attempt->cashShift?->public_id;
                $drawer = $shiftId === null ? null : $this->drawers->lock($outlet, $shiftId);

                if ($drawer?->status !== 'OPEN' && in_array($decision, ['CONFIRMED_PAID', 'REFUND_REQUIRED'], true)) {
                    throw new BusinessConflict('DRAWER_NOT_OPEN', 'Dana tunai harus dicocokkan dengan laci penerimaan yang masih aktif.');
                }
            }

            $alreadyPaid = $order->payments()->where('status', 'CONFIRMED')->exists();
            $maySettle = $order->order_status === 'OPEN' && ! $alreadyPaid && $receivedAt !== null
                && in_array($order->payment_status, ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW'], true)
                && ($order->payment_flow === 'PAY_LATER_POSTPAID' || ($order->payment_expires_at !== null
                    && $receivedAt->lessThan($order->payment_expires_at)))
                && $attempt->amount_due === $order->grand_total;
            $stamp = ['review_resolved_by' => $actor->id, 'review_resolved_at' => now()];

            match ($decision) {
                'STILL_UNCERTAIN' => $this->hold($order, $attempt, $alreadyPaid),
                'CONFIRMED_PAID' => $this->settle($outlet, $order, $attempt, $actor, $maySettle, $received, $proof, $stamp),
                'RELEASED_UNPAID' => $this->release($order, $attempt, $alreadyPaid, $proof, $stamp),
                'REFUND_REQUIRED' => $this->referRefund($outlet, $order, $attempt, $actor, $alreadyPaid, $maySettle, $received, $proof, $evidence, $stamp),
                default => throw new BusinessConflict('INVALID_REVIEW_DECISION', 'Keputusan pemeriksaan tidak dikenali.'),
            };

            $this->audit->record($actor, 'pos.payment_reviewed', $attempt, [
                'order_id' => $order->id, 'decision' => $decision, 'request_key' => $requestKey, 'evidence_hash' => $evidenceHash,
                'received_amount' => $decision === 'RELEASED_UNPAID' ? 0 : $received, 'received_at' => $receivedAt?->toIso8601String(),
                'proof_reference' => $proof, 'cash_shift_id' => $attempt->cash_shift_id,
            ], $evidence);
            ScreenChanged::order($order);

            return $this->result($order, $attempt);
        });
    }

    private function hold(Order $order, Payment $attempt, bool $paid): void
    {
        $attempt->update(['status' => 'NEEDS_REVIEW']);

        if (! $paid && in_array($order->payment_status, ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW'], true)) {
            $order->update(['payment_status' => 'NEEDS_REVIEW']);
        }
    }

    /** @param array<string, mixed> $stamp */
    private function settle(Outlet $outlet, Order $order, Payment $payment, User $actor, bool $maySettle, ?int $received, ?string $proof, array $stamp): void
    {
        if (! $maySettle || $received === null) {
            throw new BusinessConflict('PAYMENT_CANNOT_SETTLE', 'Bukti ini tidak dapat melunasi pesanan. Periksa jalur rujukan refund.');
        }

        $this->payments->settle($outlet, $order, $payment, $actor, $received, $proof,
            [...$stamp, 'review_resolution' => 'CONFIRMED_PAID']);
    }

    /** @param array<string, mixed> $stamp */
    private function release(Order $order, Payment $attempt, bool $paid, ?string $proof, array $stamp): void
    {
        $attempt->update([...$stamp, 'status' => 'CANCELLED', 'review_resolution' => 'RELEASED_UNPAID',
            'verified_received_amount' => 0, 'external_proof_ref' => $proof]);

        if (! $paid && in_array($order->payment_status, ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW'], true)) {
            $order->update(['payment_status' => 'UNPAID', ...$this->expiryAttributes($order)]);
        }
    }

    /** @param array<string, mixed> $stamp */
    private function referRefund(Outlet $outlet, Order $order, Payment $payment, User $actor, bool $paid,
        bool $maySettle, ?int $received, ?string $proof, string $evidence, array $stamp): void
    {
        if ($received === null || $received <= 0) {
            throw new BusinessConflict('REFUND_REQUIRES_RECEIPT', 'Masukkan jumlah dana yang terverifikasi masuk.');
        }

        if ($maySettle && $received === $order->grand_total) {
            throw new BusinessConflict('PAYMENT_CAN_SETTLE', 'Dana cocok dan masuk tepat waktu. Gunakan keputusan Konfirmasi dana.');
        }

        $payment->update([...$stamp, 'review_resolution' => 'REFUND_REQUIRED', 'receipt_disposition' => 'RECONCILIATION_ONLY',
            'verified_received_amount' => $received, 'external_proof_ref' => $proof]);
        $this->hold($order, $payment, $paid);

        if (! $paid) {
            $order->update($this->expiryAttributes($order));
        }

        $approval = ApprovalRequest::query()->create([
            'outlet_id' => $outlet->id, 'order_id' => $order->id, 'requested_by' => $actor->id, 'request_type' => 'REFUND',
            'reason' => $evidence, 'payload' => [
                'payment_id' => $payment->id, 'payment_public_id' => $payment->public_id,
                'amount' => $received, 'source' => 'POS_PAYMENT_REVIEW',
            ],
        ]);
        $this->audit->record($actor, 'approval.requested', $approval, ['payment_id' => $payment->id], $evidence);
        ScreenChanged::approval((int) $outlet->id);
    }

    /** @return array<string, mixed> */
    private function expiryAttributes(Order $order): array
    {
        return $order->order_status === 'OPEN' && $order->payment_flow === 'PAY_AT_OUTLET_PREPAID'
            && $order->payment_expires_at !== null && $order->payment_expires_at->lessThanOrEqualTo(now())
            ? ['order_status' => 'EXPIRED', 'closed_at' => now()] : [];
    }

    /** @return array<string, mixed> */
    private function result(Order $order, Payment $attempt): array
    {
        return [
            'attempt_public_id' => $attempt->public_id, 'status' => $attempt->status, 'resolution' => $attempt->review_resolution,
            'order_status' => $order->order_status, 'payment_status' => $order->payment_status,
        ];
    }
}
