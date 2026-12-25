<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\OutletPaymentDeadlines;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OutletPaymentDeadlineController extends Controller
{
    public function __invoke(Request $request, OutletPaymentDeadlines $deadlines): JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User && $actor->outlet_id !== null, 403);
        $outlet = $actor->outlet()->firstOrFail();
        Gate::authorize('operatePos', $outlet);

        $data = $request->validate([
            'duration_minutes' => ['required', 'integer', 'between:1,1440', 'min:'.((int) $outlet->pay_at_outlet_default_minutes + 1)],
            'period_minutes' => ['required', 'integer', 'between:1,1440'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return response()->json($deadlines->extend($outlet, $actor, (int) $data['duration_minutes'], (int) $data['period_minutes'],
            $data['reason'], (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE)));
    }
}
