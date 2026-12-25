<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Ordering\Order;
use Illuminate\Broadcasting\Broadcasters\PusherBroadcaster;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Broadcast;

class ScreenChannelController extends Controller
{
    public function __invoke(Request $request, GuestTableSessions $sessions): JsonResponse
    {
        abort_unless(config('broadcasting.default') === 'reverb', 404);
        $data = $request->validate([
            'socket_id' => ['required', 'string', 'regex:/\A[0-9]{1,20}\.[0-9]{1,20}\z/'],
            'channel_name' => ['required', 'string', 'max:90'],
        ]);
        $broadcaster = Broadcast::connection();
        abort_unless($broadcaster instanceof PusherBroadcaster, 404);
        $channel = $data['channel_name'];

        if (preg_match('/\Aprivate-guest-order\.([0-7][0-9A-HJKMNP-TV-Z]{25})\z/i', $channel, $matches)) {
            $order = Order::query()->where('public_id', $matches[1])->first();
            abort_unless($order !== null && $sessions->ownsOrder($request->session(), $order), 403);

            return response()->json($broadcaster->validAuthenticationResponse($request, true), headers: ['Cache-Control' => 'private, no-store']);
        }

        abort_unless(preg_match('/\Aprivate-outlet\.[1-9][0-9]{0,18}\.(kds|pos|delivery|manager)\z/', $channel) === 1, 403);

        return response()->json($broadcaster->auth($request), headers: ['Cache-Control' => 'private, no-store']);
    }
}
