<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderCorrection;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrderCorrectionController extends Controller
{
    public function store(Request $request, Order $order, OrderCorrection $corrections): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        $outlet = $actor->outlet()->firstOrFail();
        Gate::authorize('operatePos', $outlet);
        $data = $request->validate([
            'item_id' => ['required', 'integer', 'min:1'],
            'modifier_option_ids' => ['present', 'array', 'list', 'max:30'],
            'modifier_option_ids.*' => ['required', 'string', 'regex:/\A[1-9][0-9]{0,17}\z/', 'distinct'],
            'notes' => ['nullable', 'string', 'max:250'],
            'reason' => ['required', 'string', 'max:500'],
            'customer_confirmed' => ['required', 'accepted'],
        ]);

        return response()->json($corrections->request($outlet, $order, $actor, (int) $data['item_id'],
            $data['modifier_option_ids'], $data['notes'] ?? null, $data['reason'], (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE)));
    }
}
