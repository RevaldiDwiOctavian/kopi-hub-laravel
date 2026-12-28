<?php

namespace App\Http\Controllers;

use App\Domains\Outlet\Outlet;
use App\Domains\Payment\Refund;
use App\Domains\Payment\RefundWorkflow;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class RefundController extends Controller
{
    public function start(Request $request, Refund $refund, RefundWorkflow $workflow): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate(['shift_id' => ['nullable', 'ulid']]);

        return $this->result($workflow->start($outlet, $refund, $actor, $request->session()->getId(),
            (string) $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE), $data['shift_id'] ?? null));
    }

    public function disburse(Request $request, Refund $refund, RefundWorkflow $workflow): JsonResponse
    {
        return $this->record($request, $refund, $workflow, false);
    }

    public function resolve(Request $request, Refund $refund, RefundWorkflow $workflow): JsonResponse
    {
        return $this->record($request, $refund, $workflow, true);
    }

    private function record(Request $request, Refund $refund, RefundWorkflow $workflow, bool $review): JsonResponse
    {
        [$actor, $outlet] = $this->context($request);
        $data = $request->validate([
            'disbursement_reference' => ['required', 'string', 'size:64'],
            'outcome' => ['required', Rule::in($review ? ['COMPLETED', 'NOT_DISBURSED', 'STILL_UNCERTAIN'] : ['COMPLETED', 'STILL_UNCERTAIN'])],
            'evidence' => ['required', 'string', 'max:255'],
        ]);

        return $this->result($workflow->record($outlet, $refund, $actor, $request->session()->getId(),
            $data['disbursement_reference'], $data['outcome'], $data['evidence'], $review));
    }

    private function result(Refund $refund): JsonResponse
    {
        return response()->json($refund->only(['public_id', 'amount', 'refund_method', 'status', 'disbursement_reference', 'proof_reference']))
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
