<?php

namespace App\Domains\Shift;

use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Payment\Payment;
use App\Domains\Payment\Refund;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

class DrawerOperations
{
    public function __construct(private readonly AuditWriter $audit) {}

    public function open(Outlet $outlet, User $actor, string $drawer, int $opening): CashDrawerShift
    {
        return DB::transaction(function () use ($outlet, $actor, $drawer, $opening): CashDrawerShift {
            Outlet::query()->whereKey($outlet->getKey())->lockForUpdate()->firstOrFail();

            if (CashDrawerShift::query()->where('outlet_id', $outlet->id)->where('drawer_code', $drawer)->where('status', 'OPEN')->exists()) {
                throw new BusinessConflict('DRAWER_ALREADY_OPEN', 'Laci masih memiliki shift aktif.');
            }

            $shift = CashDrawerShift::query()->create([
                'outlet_id' => $outlet->id, 'drawer_code' => $drawer, 'opened_by_user_id' => $actor->id,
                'opening_balance' => $opening, 'opened_at' => now(), 'status' => 'OPEN',
            ]);
            $this->audit->record($actor, 'drawer.opened', $shift, ['opening_balance' => $opening]);
            ScreenChanged::cash((int) $outlet->id);

            return $shift;
        });
    }

    public function movement(Outlet $outlet, User $actor, string $shiftId, string $kind, int $amount, string $reason, string $requestKey): CashMovement
    {
        return DB::transaction(function () use ($outlet, $actor, $shiftId, $kind, $amount, $reason, $requestKey): CashMovement {
            $shift = $this->lock($outlet, $shiftId);
            $key = hash('sha256', $actor->id.':'.$requestKey);
            $prior = $shift->movements()->where('idempotency_key', $key)->first();

            if ($prior !== null) {
                if ($prior->movement_type !== $kind || $prior->amount !== $amount || $prior->reason !== $reason) {
                    throw new BusinessConflict('IDEMPOTENCY_CONFLICT', 'Kunci pengiriman sudah dipakai untuk mutasi yang berbeda.');
                }

                return $prior;
            }

            $closedAdjustment = $kind === 'POST_CLOSE_ADJUSTMENT';

            if ($shift->status !== ($closedAdjustment ? 'CLOSED' : 'OPEN')) {
                throw new BusinessConflict('DRAWER_STATUS_CHANGED', 'Status shift tidak sesuai dengan jenis mutasi.');
            }

            if ($kind === 'CASH_OUT' && $amount > $this->availableCash($shift)) {
                throw new BusinessConflict('DRAWER_INSUFFICIENT_CASH', 'Kas keluar melebihi saldo laci yang tercatat.');
            }

            $movement = $shift->movements()->create([
                'outlet_id' => $outlet->id, 'movement_type' => $kind, 'amount' => $amount,
                'reason' => $reason, 'actor_user_id' => $actor->id, 'idempotency_key' => $key,
            ]);
            $this->audit->record($actor, 'drawer.movement_recorded', $shift, [
                'movement_id' => $movement->id, 'type' => $kind, 'amount' => $amount,
            ], $reason);
            ScreenChanged::cash((int) $outlet->id);

            return $movement;
        });
    }

    public function close(Outlet $outlet, User $actor, string $shiftId, int $counted, ?string $reason): CashDrawerShift
    {
        return DB::transaction(function () use ($outlet, $actor, $shiftId, $counted, $reason): CashDrawerShift {
            $shift = $this->lock($outlet, $shiftId);

            if ($shift->status === 'CLOSED') {
                if ($shift->actual_cash_counted === $counted && $shift->variance_reason === $reason
                    && $shift->closed_by_user_id === $actor->id) {
                    return $shift;
                }

                throw new BusinessConflict('DRAWER_ALREADY_CLOSED', 'Shift sudah ditutup. Muat ulang rincian laci.');
            }

            $this->ensureNoUncertainCash($shift);
            $balance = $this->balance($shift);
            $variance = $counted - $balance['expected'];

            if ($variance !== 0 && $reason === null) {
                throw new BusinessConflict('DRAWER_VARIANCE_REASON_REQUIRED', 'Isi alasan selisih uang fisik.', [
                    'expected' => $balance['expected'], 'variance' => $variance,
                    'errors' => ['reason' => ['Isi alasan selisih uang fisik.']],
                ], 422);
            }

            $handover = $this->handover($outlet);

            $shift->update([
                'status' => 'CLOSED', 'closed_at' => now(), 'closed_by_user_id' => $actor->id,
                'expected_cash_balance' => $balance['expected'], 'actual_cash_counted' => $counted,
                'variance_amount' => $variance, 'variance_reason' => $reason,
                'handover_snapshot' => [...$handover, 'balance' => $balance],
            ]);
            $this->audit->record($actor, 'drawer.closed', $shift, [
                'expected' => $balance['expected'], 'counted' => $counted, 'variance' => $variance,
            ], $reason);
            ScreenChanged::cash((int) $outlet->id);

            return $shift;
        });
    }

    public function lock(Outlet $outlet, string $shiftId): CashDrawerShift
    {
        return CashDrawerShift::query()->where('outlet_id', $outlet->id)->where('public_id', $shiftId)
            ->lockForUpdate()->firstOrFail();
    }

    /** @return array{opening: int, sales: int, reconciled: int, refunds: int, cash_in: int, cash_out: int, expected: int} */
    public function balance(CashDrawerShift $shift): array
    {
        $opening = (int) $shift->opening_balance;
        $sales = (int) Payment::query()->where('cash_shift_id', $shift->id)->where('method', 'CASH')
            ->where('status', 'CONFIRMED')->sum('amount_due');
        $reconciled = (int) Payment::query()->where('cash_shift_id', $shift->id)->where('method', 'CASH')
            ->where('receipt_disposition', 'RECONCILIATION_ONLY')->whereIn('review_resolution', ['REFUND_REQUIRED', 'REFUNDED'])
            ->sum('verified_received_amount');
        $refunds = (int) Refund::query()->where('cash_shift_id', $shift->id)->where('refund_method', 'CASH')
            ->where('status', 'COMPLETED')->sum('amount');
        $cashIn = (int) $shift->movements()->where('movement_type', 'CASH_IN')->sum('amount');
        $cashOut = (int) $shift->movements()->where('movement_type', 'CASH_OUT')->sum('amount');

        return [
            'opening' => $opening, 'sales' => $sales, 'reconciled' => $reconciled, 'refunds' => $refunds, 'cash_in' => $cashIn,
            'cash_out' => $cashOut, 'expected' => $opening + $sales + $reconciled - $refunds + $cashIn - $cashOut,
        ];
    }

    public function hasUncertainCash(CashDrawerShift $shift): bool
    {
        return Payment::query()->where('cash_shift_id', $shift->id)->where('method', 'CASH')
            ->whereIn('status', ['IN_PROGRESS', 'NEEDS_REVIEW'])->whereNull('review_resolution')->exists()
            || Refund::query()->where('cash_shift_id', $shift->id)->where('refund_method', 'CASH')
                ->whereIn('status', ['DISBURSEMENT_IN_PROGRESS', 'DISBURSEMENT_NEEDS_REVIEW'])->exists();
    }

    public function availableCash(CashDrawerShift $shift): int
    {
        $held = (int) Refund::query()->where('cash_shift_id', $shift->id)
            ->whereIn('status', ['DISBURSEMENT_IN_PROGRESS', 'DISBURSEMENT_NEEDS_REVIEW'])->sum('amount');

        return $this->balance($shift)['expected'] - $held;
    }

    private function ensureNoUncertainCash(CashDrawerShift $shift): void
    {
        if ($this->hasUncertainCash($shift)) {
            throw new BusinessConflict('DRAWER_HAS_UNCERTAIN_CASH', 'Cocokkan hasil penerimaan atau pencairan tunai sebelum menutup laci.');
        }
    }

    /** @return array<string, mixed> */
    private function handover(Outlet $outlet): array
    {
        $tab = Order::query()->where('outlet_id', $outlet->id)->where('order_status', 'OPEN')
            ->where('payment_flow', 'PAY_LATER_POSTPAID')->whereIn('payment_status', ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW']);
        $review = Order::query()->where('outlet_id', $outlet->id)->where(function ($query): void {
            $query->where('payment_status', 'NEEDS_REVIEW')
                ->orWhereHas('payments', fn ($payments) => $payments->where('status', 'NEEDS_REVIEW')
                    ->whereRaw("review_resolution IS DISTINCT FROM 'REFUNDED'"));
        });
        $fields = ['public_id', 'short_code', 'grand_total', 'payment_status'];

        return [
            'open_tabs' => $tab->orderBy('id')->get($fields)->toArray(),
            'payment_reviews' => $review->orderBy('id')->get($fields)->toArray(),
            'pending_refunds' => Refund::query()->where('outlet_id', $outlet->id)
                ->whereIn('status', ['WAITING_WITHDRAWAL', 'APPROVED_PENDING_DISBURSEMENT'])
                ->orderBy('id')->get(['public_id', 'refund_method', 'amount', 'status'])->toArray(),
        ];
    }
}
