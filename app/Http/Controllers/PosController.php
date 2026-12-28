<?php

namespace App\Http\Controllers;

use App\Domains\Catalog\GuestMenu;
use App\Domains\Identity\ApprovalRequest;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderItem;
use App\Domains\Ordering\OrderRecovery;
use App\Domains\Ordering\PosCheckout;
use App\Domains\Outlet\Outlet;
use App\Domains\Payment\PosPayments;
use App\Domains\Payment\Refund;
use App\Domains\Shift\CashDrawerShift;
use App\Domains\Shift\CashMovement;
use App\Domains\Shift\DrawerOperations;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Http\Requests\PosCheckoutRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class PosController extends Controller
{
    public function index(Request $request, GuestMenu $menu, DrawerOperations $drawers, PosPayments $payments, OrderRecovery $recovery): Response
    {
        [$actor, $outlet] = $this->context($request);
        $filters = $request->validate([
            'code' => ['nullable', 'string', 'alpha_num:ascii', 'max:10'],
            'table' => ['nullable', 'ulid'],
            'order' => ['nullable', 'ulid'],
            'shift' => ['nullable', 'ulid'],
        ]);
        $filters['code'] = isset($filters['code']) ? strtoupper($filters['code']) : null;
        $filters['table'] ??= null;
        $selected = isset($filters['order']) ? $this->orders($outlet)->withExists('receipt')
            ->where('public_id', $filters['order'])->firstOrFail() : null;
        $replacement = $selected === null ? null : $recovery->replacement($selected, guest: false);
        $ticket = $selected !== null ? ProductionTicket::query()
            ->where('order_id', $selected->id)->where('ticket_type', 'PRIMARY')->first() : null;
        $withdrawalPending = $ticket?->pending_cancellation_approval_id !== null;
        $canCancel = $ticket !== null && ! $withdrawalPending && ! in_array($ticket->delivery_status, ['DELIVERED', 'CANCELLED'], true)
            && $selected->order_status === 'OPEN'
            && ($selected->payment_status === 'PAID' || ($selected->payment_status === 'UNPAID' && $selected->payment_flow === 'PAY_LATER_POSTPAID'));
        $cancellationRequested = $canCancel && ApprovalRequest::query()->where('order_id', $selected->id)
            ->where('request_type', 'CANCELLATION')->where('status', 'PENDING')->exists();

        return Inertia::render('CashierPos', [
            'outletId' => $outlet->id,
            'outletName' => $outlet->name,
            'storageScope' => $actor->public_id,
            'serviceOpen' => $outlet->is_service_open,
            'deadlineWindow' => [
                'default' => (int) $outlet->pay_at_outlet_default_minutes,
                'current' => $outlet->paymentWindowMinutesAt(now()),
                'ends_at' => $outlet->pay_at_outlet_extended_until?->toIso8601String(),
            ],
            'manager' => $actor->role === 'MANAGER',
            'filters' => $filters,
            'tables' => fn () => $outlet->tables()->orderBy('table_number')->orderBy('id')->get(['public_id', 'table_number', 'is_active']),
            'categories' => fn () => $menu->forOutlet((int) $outlet->id),
            'groups' => fn () => $this->groups($outlet, $filters['code'], $filters['table']),
            'selected' => $selected === null ? null : [
                ...$this->orderCard($selected),
                'hasReceipt' => (bool) $selected->getAttribute('receipt_exists'),
                'withdrawalPending' => $withdrawalPending,
                'canCancel' => $canCancel,
                'cancellationRequested' => $cancellationRequested,
                'canRemake' => $ticket?->delivery_status === 'DELIVERED' && in_array($selected->order_status, ['OPEN', 'COMPLETED'], true)
                    && ! in_array($selected->payment_status, ['REFUNDED', 'REFUND_PENDING'], true),
                'canWriteOff' => $ticket?->delivery_status === 'DELIVERED' && $selected->payment_flow === 'PAY_LATER_POSTPAID'
                    && $selected->order_status === 'OPEN' && $selected->payment_status === 'UNPAID',
                'canCorrect' => $ticket !== null && ! $withdrawalPending && ! in_array($ticket->delivery_status, ['DELIVERED', 'CANCELLED'], true)
                    && $selected->order_status === 'OPEN' && in_array($selected->payment_status, ['UNPAID', 'PAID'], true),
            ],
            'recovery' => $selected !== null && ($replacement !== null || $recovery->canRecover($selected, guest: false)) ? [
                'id' => $selected->public_id,
                'code' => $selected->short_code,
                'table' => $selected->table->public_id,
                'lines' => $recovery->draft($selected),
                'replacementId' => $replacement?->public_id,
            ] : null,
            'paymentAttempt' => fn () => $selected === null ? null : $payments->current($selected, $actor, $request->session()->getId()),
            'refunds' => fn () => $selected === null ? [] : Refund::query()->where('order_id', $selected->id)->with('payment')
                ->orderByDesc('id')->get()->map(fn (Refund $refund) => [
                    ...$refund->only(['public_id', 'amount', 'status', 'refund_method', 'proof_reference', 'disbursement_reference', 'disbursed_by_user_id']),
                    'simulated' => $refund->payment->gateway_provider === 'SIMULATOR',
                ]),
            'refundSources' => fn () => $selected === null ? [] : $selected->payments()->where(function (Builder $query): void {
                $query->where('status', 'CONFIRMED')->orWhere(fn (Builder $query) => $query->where('receipt_disposition', 'RECONCILIATION_ONLY')
                    ->where('verified_received_amount', '>', 0));
            })->get(['public_id', 'method', 'verified_received_amount', 'amount_due', 'gateway_provider']),
            'actorId' => $actor->id,
            'drawers' => fn () => $this->shiftPanel($outlet, $drawers, $filters['shift'] ?? null),
        ]);
    }

    public function quote(PosCheckoutRequest $request, PosCheckout $checkout): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);

        return response()->json($checkout->quote($outlet, $actor, (string) $request->validated('table_id'), $request->cart()))
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(PosCheckoutRequest $request, PosCheckout $checkout): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $order = $checkout->place($outlet, $actor, (string) $request->validated('table_id'), $request->cart(),
            (string) $request->validated('quote_token'), (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE));

        return response()->json(['public_id' => $order->public_id, 'short_code' => $order->short_code])
            ->header('Cache-Control', 'private, no-store');
    }

    /** @return Builder<Order> */
    private function orders(Outlet $outlet): Builder
    {
        return Order::query()->where('outlet_id', $outlet->id)->with(['table', 'items.product', 'latestPayment']);
    }

    /** @return array<string, mixed> */
    private function groups(Outlet $outlet, ?string $code, ?string $table): array
    {
        $query = $this->orders($outlet)
            ->when($code !== null, fn (Builder $orders) => $orders->where('short_code', 'like', $code.'%'))
            ->when($table !== null, fn (Builder $orders) => $orders->whereHas('table', fn ($tables) => $tables->where('public_id', $table)));
        $review = fn (Builder $orders) => $orders->where('payment_status', 'NEEDS_REVIEW')
            ->orWhereHas('payments', fn ($payments) => $payments->where('status', 'NEEDS_REVIEW')
                ->whereRaw("review_resolution IS DISTINCT FROM 'REFUNDED'"));
        $collectible = fn (Builder $orders) => $orders->where('order_status', 'OPEN')
            ->whereIn('payment_status', ['UNPAID', 'IN_PROGRESS']);

        return [
            'waiting' => $this->page((clone $query)->whereNot($review)->where($collectible)
                ->whereIn('payment_flow', ['PAY_AT_OUTLET_PREPAID', 'QRIS_PREPAID']), 'waiting'),
            'tabs' => $this->page((clone $query)->whereNot($review)->where($collectible)
                ->where('payment_flow', 'PAY_LATER_POSTPAID'), 'tabs'),
            'review' => $this->page((clone $query)->where($review), 'review'),
            'history' => $this->page((clone $query)->whereNot($review)->whereNot($collectible), 'history'),
        ];
    }

    /** @param Builder<Order> $query
     * @return array<string, mixed>
     */
    private function page(Builder $query, string $page): array
    {
        $result = $query->orderByDesc('placed_at')->orderByDesc('id')->simplePaginate(12, pageName: $page)->withQueryString();

        return [
            'orders' => $result->getCollection()->map($this->orderCard(...))->all(),
            'next' => $result->nextPageUrl(),
            'previous' => $result->previousPageUrl(),
        ];
    }

    /** @return array<string, mixed> */
    private function orderCard(Order $order): array
    {
        return [
            'id' => $order->public_id,
            'code' => $order->short_code,
            'table' => $order->table->table_number,
            'placed_at' => $order->placed_at->toIso8601String(),
            'deadline' => $order->payment_expires_at?->toIso8601String(),
            'flow' => $order->payment_flow,
            'method' => $order->latestPayment?->method,
            'status' => $order->order_status,
            'payment' => $order->payment_status,
            'attempt_status' => $order->latestPayment?->status,
            'walk_in' => $order->created_by_user_id !== null && $order->guest_session_id === null,
            'total' => $order->grand_total,
            'items' => $order->items->map(fn (OrderItem $item) => [
                'id' => $item->id,
                'product_id' => $item->product->public_id,
                'modifier_ids' => array_column($item->modifiers_snapshot, 'id'),
                'name' => $item->product_name_snapshot, 'quantity' => $item->quantity,
                'notes' => $item->notes, 'options' => array_column($item->modifiers_snapshot ?? [], 'name'),
                'status' => $item->item_status, 'total' => $item->line_total,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function shiftPanel(Outlet $outlet, DrawerOperations $drawers, ?string $closedId): array
    {
        $query = CashDrawerShift::query()->where('outlet_id', $outlet->id);
        $history = (clone $query)->where('status', 'CLOSED')->orderByDesc('closed_at')->orderByDesc('id');
        $closed = $closedId === null ? (clone $history)->first() : (clone $history)->where('public_id', $closedId)->firstOrFail();

        return [
            'active' => (clone $query)->where('status', 'OPEN')->orderBy('drawer_code')->get()
                ->map(fn (CashDrawerShift $shift) => [
                    'id' => $shift->public_id, 'code' => $shift->drawer_code, 'opened_at' => $shift->opened_at->toIso8601String(),
                    'balance' => $drawers->balance($shift), 'uncertain' => $drawers->hasUncertainCash($shift),
                ])->all(),
            'history' => $history->limit(20)->get(['public_id', 'drawer_code', 'closed_at']),
            'closed' => $closed === null ? null : [
                'id' => $closed->public_id, 'code' => $closed->drawer_code, 'closed_at' => $closed->closed_at?->toIso8601String(),
                'expected' => $closed->expected_cash_balance, 'counted' => $closed->actual_cash_counted,
                'variance' => $closed->variance_amount, 'reason' => $closed->variance_reason,
                'handover' => $closed->handover_snapshot,
                'movements' => $closed->movements()->with('actor:id,name')->orderBy('id')->get()
                    ->map(fn (CashMovement $entry) => [
                        ...$entry->only(['id', 'movement_type', 'amount', 'reason', 'created_at']),
                        'actor_name' => $entry->actor->name,
                    ])->all(),
            ],
        ];
    }

    /** @return array{User, Outlet} */
    private function context(Request $request): array
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        $outlet = $actor->outlet()->firstOrFail();
        Gate::authorize('operatePos', $outlet);

        return [$actor, $outlet];
    }
}
