<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderRecovery;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Http\Middleware\ResolveGuestTableSession;
use App\Http\Requests\ReorderRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderRecoveryController extends Controller
{
    public function cancel(Request $request, Order $order, GuestTableSessions $sessions, OrderRecovery $recovery): JsonResponse
    {
        abort_unless($sessions->ownsOrder($request->session(), $order), 404);
        $recovery->cancel($order);

        return response()->json(['recovery_url' => route('guest.menu', ['recovery' => $order->public_id], absolute: false)])
            ->header('Cache-Control', 'private, no-store');
    }

    public function guest(ReorderRequest $request, Order $order, GuestTableSessions $sessions, OrderRecovery $recovery): JsonResponse
    {
        abort_unless($sessions->ownsOrder($request->session(), $order), 404);
        $visit = $request->attributes->get(ResolveGuestTableSession::ATTRIBUTE);

        return response()->json($recovery->recover(
            $order, $request->cart(), $visit instanceof GuestSession ? $visit : null, null,
            $request->validated('quote_token'), $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE),
        ))->header('Cache-Control', 'private, no-store');
    }

    public function pos(ReorderRequest $request, Order $order, OrderRecovery $recovery): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        Gate::authorize('operatePos', $actor->outlet()->firstOrFail());
        abort_unless($actor->outlet_id === $order->outlet_id, 404);

        return response()->json($recovery->recover(
            $order, $request->cart(), null, $actor,
            $request->validated('quote_token'), $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE),
        ))->header('Cache-Control', 'private, no-store');
    }
}
