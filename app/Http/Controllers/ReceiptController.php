<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\Order;
use App\Domains\Payment\Receipt;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class ReceiptController extends Controller
{
    public function guest(Request $request, Order $order, GuestTableSessions $sessions): Response
    {
        abort_unless($sessions->ownsOrder($request->session(), $order), 404);

        return $this->show($request, $order, canPrint: false);
    }

    public function pos(Request $request, Order $order): Response
    {
        $this->authorizePos($request, $order);

        return $this->show($request, $order, canPrint: true);
    }

    public function recordPrint(Request $request, Order $order): JsonResponse
    {
        $this->authorizePos($request, $order);
        $request->validate(['width' => ['required', 'integer', 'in:58,80']]);

        $receipt = $order->receipt()->firstOrFail();
        Receipt::query()->whereKey($receipt->getKey())->increment('print_count', 1, ['last_printed_at' => now()]);
        $receipt->refresh();

        return response()->json(['print_count' => (int) $receipt->print_count])
            ->header('Cache-Control', 'private, no-store');
    }

    private function show(Request $request, Order $order, bool $canPrint): Response
    {
        $receipt = $order->receipt()->firstOrFail();
        $response = Inertia::render('DigitalReceipt', [
            'orderId' => $order->public_id,
            'number' => $receipt->receipt_number,
            'snapshot' => $receipt->receipt_snapshot,
            'canPrint' => $canPrint,
            'printCount' => $canPrint ? (int) $receipt->print_count : null,
        ])->toResponse($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function authorizePos(Request $request, Order $order): void
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize('operatePos', $actor->outlet()->firstOrFail());
        abort_unless($order->outlet_id === $actor->outlet_id, 404);
    }
}
