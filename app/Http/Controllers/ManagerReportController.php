<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\Order;
use App\Domains\Payment\Payment;
use App\Domains\Payment\Refund;
use App\Domains\Shift\CashDrawerShift;
use App\Domains\Shift\DrawerOperations;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ManagerReportController extends Controller
{
    public function shifts(Request $request, DrawerOperations $drawers): Response
    {
        $actor = $this->manager($request);
        $filters = $request->validate(['shift' => ['nullable', 'ulid']]);
        $shifts = CashDrawerShift::query()->where('outlet_id', $actor->outlet_id);
        $shift = isset($filters['shift']) ? (clone $shifts)->where('public_id', $filters['shift'])->firstOrFail()
            : (clone $shifts)->latest('opened_at')->latest('id')->first();
        $report = null;
        if ($shift !== null) {
            $from = $shift->opened_at;
            $until = $shift->closed_at ?? now();
            $payments = Payment::query()->where('outlet_id', $actor->outlet_id)->where('status', 'CONFIRMED')
                ->with('order:id,short_code,public_id')->orderBy('confirmed_at');
            $payments->where(fn ($query) => $query->where('cash_shift_id', $shift->id)->orWhere(fn ($nonCash) => $nonCash
                ->where('method', '<>', 'CASH')->where('confirmed_at', '>=', $from)->where('confirmed_at', '<', $until)));
            $refunds = Refund::query()->where('outlet_id', $actor->outlet_id)->where('status', 'COMPLETED')->with('payment.order:id,short_code,public_id')
                ->where(fn ($query) => $query->where('cash_shift_id', $shift->id)->orWhere(fn ($nonCash) => $nonCash
                    ->where('refund_method', 'NON_CASH')->where('completed_at', '>=', $from)->where('completed_at', '<', $until)))->orderBy('completed_at')->get();
            $losses = DB::table('bad_debt_write_offs')->join('orders', 'orders.id', '=', 'bad_debt_write_offs.order_id')
                ->where('bad_debt_write_offs.outlet_id', $actor->outlet_id)->where('approved_at', '>=', $from)->where('approved_at', '<', $until)
                ->get(['orders.public_id as order', 'orders.short_code as code', 'amount', 'reason', 'approved_at']);
            $receipts = $payments->get();
            $reconciled = Payment::query()->where('outlet_id', $actor->outlet_id)->where('receipt_disposition', 'RECONCILIATION_ONLY')
                ->where('method', '<>', 'CASH')->where('verified_received_amount', '>', 0)->with('order:id,short_code,public_id')
                ->whereRaw('coalesce(provider_paid_at, review_resolved_at) >= ? AND coalesce(provider_paid_at, review_resolved_at) < ?', [$from, $until])
                ->get()->map(fn (Payment $payment) => [
                    ...$payment->only(['public_id', 'method', 'verified_received_amount', 'gateway_reference_id', 'merchant_attempt_ref']),
                    'order' => $payment->order->public_id, 'code' => $payment->order->short_code,
                ]);
            $openTabs = $shift->handover_snapshot['open_tabs'] ?? null;
            if (! is_array($openTabs)) {
                $openTabs = Order::query()->where('outlet_id', $actor->outlet_id)->where('order_status', 'OPEN')
                    ->where('payment_flow', 'PAY_LATER_POSTPAID')->whereIn('payment_status', ['UNPAID', 'IN_PROGRESS', 'NEEDS_REVIEW'])
                    ->get(['public_id', 'short_code', 'grand_total', 'payment_status'])->toArray();
            }
            $report = [
                'shift' => $shift->only(['public_id', 'drawer_code', 'status', 'opened_at', 'closed_at', 'variance_amount', 'variance_reason']),
                'cash' => $shift->handover_snapshot['balance'] ?? $drawers->balance($shift),
                'byMethod' => $receipts->groupBy('method')->map(fn ($group) => (int) $group->sum('amount_due')),
                'reconciled' => $reconciled,
                'payments' => $receipts->map(fn (Payment $payment) => [
                    ...$payment->only(['public_id', 'method', 'amount_due', 'confirmed_at']),
                    'order' => $payment->order->public_id, 'code' => $payment->order->short_code,
                ]),
                'refunds' => $refunds->map(fn (Refund $refund) => [
                    ...$refund->only(['public_id', 'refund_method', 'amount', 'completed_at', 'proof_reference']),
                    'order' => $refund->payment->order->public_id, 'code' => $refund->payment->order->short_code,
                ]),
                'losses' => $losses,
                'totals' => ['refunds' => (int) $refunds->sum('amount'), 'losses' => (int) $losses->sum('amount'),
                    'openTabs' => (int) array_sum(array_column($openTabs, 'grand_total')), 'reconciled' => (int) $reconciled->sum('verified_received_amount')],
                'movements' => $shift->movements()->orderBy('id')->get(['id', 'movement_type', 'amount', 'reason', 'created_at']),
                'openTabs' => $openTabs,
            ];
        }

        return Inertia::render('ManagerShiftReport', [
            'shifts' => $shifts->latest('opened_at')->latest('id')->limit(60)->get(['public_id', 'drawer_code', 'opened_at', 'status']),
            'report' => $report,
        ]);
    }

    private function manager(Request $request): User
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize('manage', $actor->outlet()->firstOrFail());

        return $actor;
    }
}
