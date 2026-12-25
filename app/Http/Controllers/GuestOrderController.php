<?php

namespace App\Http\Controllers;

use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Ordering\GuestCheckout;
use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderItem;
use App\Domains\Ordering\OrderRecovery;
use App\Domains\Outlet\Table;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Http\Middleware\ResolveGuestTableSession;
use App\Http\Requests\GuestCheckoutRequest;
use App\Support\BusinessConflict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class GuestOrderController extends Controller
{
    public function quote(GuestCheckoutRequest $request, GuestCheckout $checkout): JsonResponse
    {
        return response()->json($checkout->quote(
            $this->visit($request), $request->cart(), $request->string('payment_flow')->toString(),
        ));
    }

    public function store(GuestCheckoutRequest $request, GuestCheckout $checkout): RedirectResponse|JsonResponse
    {
        $order = $checkout->place(
            $this->visit($request), $request->cart(), $request->string('payment_flow')->toString(),
            $request->string('quote_token')->toString(), (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE),
        );

        if ($request->expectsJson()) {
            return response()->json([
                'public_id' => $order->getRouteKey(),
                'tracker_url' => route('guest.orders.show', $order, absolute: false),
            ]);
        }

        return to_route('guest.orders.show', $order, 303);
    }

    public function show(Request $request, Order $order, GuestTableSessions $sessions, OrderRecovery $recovery): Response
    {
        abort_unless($sessions->ownsOrder($request->session(), $order), 404);

        $ticket = ProductionTicket::query()->where('order_id', $order->getKey())->where('ticket_type', 'PRIMARY')->first();
        $replacement = $recovery->replacement($order, guest: true);
        $history = Order::query()->where('guest_session_id', $order->getAttribute('guest_session_id'))
            ->where('outlet_id', $order->getAttribute('outlet_id'))->whereKeyNot($order->getKey())
            ->orderByDesc('placed_at')->orderByDesc('id')->limit(30)->get();

        $response = Inertia::render('GuestOrderTracker', [
            'order' => [
                ...$this->status($order),
                'tableNumber' => Table::query()->whereKey($order->getAttribute('table_id'))->value('table_number'),
                'paymentFlow' => $order->getAttribute('payment_flow'),
                'productionStatus' => $ticket?->getAttribute('production_status'),
                'deliveryStatus' => $ticket?->getAttribute('delivery_status'),
                'paymentExpiresAt' => $order->getAttribute('payment_expires_at')?->toIso8601String(),
                'canCancel' => $recovery->canCancel($order),
                'canRecover' => $replacement === null && $recovery->canRecover($order, guest: true),
                'replacementId' => $replacement?->public_id,
                'hasReceipt' => $order->receipt()->exists(),
                'pricing' => $order->only(['subtotal', 'service_charge', 'tax_amount', 'rounding_adjustment', 'grand_total']),
                'items' => $order->items()->orderBy('id')->get()->map(fn (OrderItem $item) => [
                    'name' => $item->getAttribute('product_name_snapshot'),
                    'quantity' => $item->getAttribute('quantity'),
                    'notes' => $item->getAttribute('notes'),
                    'lineTotal' => $item->getAttribute('line_total'),
                    'status' => $item->getAttribute('item_status'),
                    'modifiers' => array_column($item->getAttribute('modifiers_snapshot'), 'name'),
                ])->values()->all(),
            ],
            'history' => $history->map($this->status(...))->values()->all(),
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    /** @return array<string, mixed> */
    private function status(Order $order): array
    {
        return [
            'id' => $order->getRouteKey(),
            'shortCode' => $order->getAttribute('short_code'),
            'orderStatus' => $order->getAttribute('order_status'),
            'paymentStatus' => $order->getAttribute('payment_status'),
            'placedAt' => $order->getAttribute('placed_at')->toIso8601String(),
        ];
    }

    private function visit(Request $request): GuestSession
    {
        $visit = $request->attributes->get(ResolveGuestTableSession::ATTRIBUTE);

        if (! $visit instanceof GuestSession) {
            throw new BusinessConflict('TABLE_SESSION_ENDED', 'Pindai QR meja sebelum memesan.', status: 403);
        }

        return $visit;
    }
}
