<?php

namespace App\Http\Controllers;

use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Payment\PosPayments;
use App\Domains\Payment\ReviewPosPayment;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PosPaymentController extends Controller
{
    public function start(Request $request, Order $order, PosPayments $payments): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate([
            'method' => ['required', Rule::in(PosPayments::METHODS)],
            'shift_id' => ['nullable', 'required_if:method,CASH', 'prohibited_unless:method,CASH', 'ulid'],
        ]);

        return response()->json($payments->start(
            $outlet, $order, $actor, $request->session()->getId(),
            (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE), $data['method'], $data['shift_id'] ?? null,
        ))->header('Cache-Control', 'private, no-store');
    }

    public function confirm(Request $request, Order $order, PosPayments $payments): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate([
            'attempt_public_id' => ['required', 'ulid'],
            'method' => ['required', Rule::in(PosPayments::METHODS)],
            'amount_tendered' => ['required', 'integer', 'min:0'],
            'external_proof_ref' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($payments->confirm(
            $outlet, $order, $actor, $request->session()->getId(), $data['attempt_public_id'],
            $data['method'], (int) $data['amount_tendered'], $data['external_proof_ref'] ?? null,
        ))->header('Cache-Control', 'private, no-store');
    }

    public function review(Request $request, Order $order, ReviewPosPayment $review): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate([
            'attempt_public_id' => ['required', 'ulid'],
            'decision' => ['required', Rule::in(ReviewPosPayment::DECISIONS)],
            'evidence' => ['required', 'string', 'max:500'],
            'amount_received' => ['required_if:decision,CONFIRMED_PAID,REFUND_REQUIRED', 'prohibited_unless:decision,CONFIRMED_PAID,REFUND_REQUIRED', 'integer', 'min:0'],
            'received_at' => ['required_if:decision,CONFIRMED_PAID,REFUND_REQUIRED', 'prohibited_unless:decision,CONFIRMED_PAID,REFUND_REQUIRED', 'date'],
            'external_proof_ref' => ['nullable', 'string', 'max:255'],
        ]);

        return response()->json($review->resolve($outlet, $order, $actor, $data['attempt_public_id'], $data['decision'],
            $data['evidence'], isset($data['amount_received']) ? (int) $data['amount_received'] : null,
            isset($data['received_at']) ? CarbonImmutable::parse($data['received_at']) : null,
            $data['external_proof_ref'] ?? null, (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE)))
            ->header('Cache-Control', 'private, no-store');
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
