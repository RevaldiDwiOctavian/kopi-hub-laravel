<?php

namespace App\Http\Controllers;

use App\Domains\Outlet\Outlet;
use App\Domains\Shift\DrawerOperations;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CashDrawerController extends Controller
{
    public function open(Request $request, DrawerOperations $drawers): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate([
            'drawer_code' => ['sometimes', 'required', 'string', 'regex:/\A[A-Z0-9_-]{1,32}\z/'],
            'opening_balance' => ['required', 'integer', 'between:0,999999999999'],
        ]);
        $shift = $drawers->open($outlet, $actor, $data['drawer_code'] ?? 'MAIN', (int) $data['opening_balance']);

        return response()->json(['public_id' => $shift->public_id], 201);
    }

    public function movement(Request $request, DrawerOperations $drawers): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $adjustment = $request->input('type') === 'POST_CLOSE_ADJUSTMENT';

        if ($adjustment) {
            Gate::authorize('manage', $outlet);
        }

        $data = $request->validate([
            'shift_id' => ['required', 'ulid'],
            'type' => ['required', Rule::in(['CASH_IN', 'CASH_OUT', 'POST_CLOSE_ADJUSTMENT'])],
            'amount' => ['required', 'integer', $adjustment ? 'between:-999999999999,999999999999' : 'between:1,999999999999', 'not_in:0'],
            'reason' => ['required', 'string', 'max:500'],
        ]);
        $movement = $drawers->movement($outlet, $actor, $data['shift_id'], $data['type'], (int) $data['amount'],
            $data['reason'], (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE));

        return response()->json(['id' => $movement->id]);
    }

    public function close(Request $request, DrawerOperations $drawers): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate([
            'shift_id' => ['required', 'ulid'],
            'actual_cash_counted' => ['required', 'integer', 'between:0,999999999999'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $shift = $drawers->close($outlet, $actor, $data['shift_id'], (int) $data['actual_cash_counted'], $data['reason'] ?? null);

        return response()->json([
            'public_id' => $shift->public_id,
            'expected' => $shift->expected_cash_balance,
            'variance' => $shift->variance_amount,
        ]);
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
