<?php

namespace App\Http\Controllers;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\Order;
use App\Events\ScreenChanged;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller
{
    public function store(Request $request, AuditWriter $audit): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('operatePos', $actor->outlet()->firstOrFail());

        $data = $request->validate([
            'order_public_id' => ['required', 'ulid'],
            'request_type' => ['required', Rule::in(['TICKET_CORRECTION', 'CANCELLATION', 'REFUND', 'REMAKE', 'BAD_DEBT_WRITE_OFF'])],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $key = $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE);
        abort_unless(is_string($key), 422);

        DB::transaction(function () use ($actor, $data, $audit, $key): void {
            $order = Order::query()->where('outlet_id', $actor->outlet_id)
                ->where('public_id', $data['order_public_id'])->lockForUpdate()->firstOrFail();

            $existing = ApprovalRequest::query()->where('order_id', $order->getKey())
                ->where('requested_by', $actor->id)->where('payload->idempotency_key', $key)->first();

            if ($existing !== null) {
                abort_unless($existing->getAttribute('request_type') === $data['request_type']
                    && $existing->getAttribute('reason') === $data['reason'], 409, 'IDEMPOTENCY_KEY_CONFLICT');

                return;
            }

            $approval = ApprovalRequest::query()->create([
                'outlet_id' => $actor->outlet_id,
                'order_id' => $order->getKey(),
                'requested_by' => $actor->id,
                'request_type' => $data['request_type'],
                'reason' => $data['reason'],
                'payload' => ['idempotency_key' => $key],
            ]);
            $audit->record($actor, 'approval.requested', $approval, reason: $data['reason']);
            ScreenChanged::approval((int) $actor->outlet_id);
        });

        return back();
    }

    public function approve(Request $request, ApprovalRequest $approval, AuditWriter $audit): RedirectResponse
    {
        return $this->decide($request, $approval, $audit, 'APPROVED');
    }

    public function reject(Request $request, ApprovalRequest $approval, AuditWriter $audit): RedirectResponse
    {
        return $this->decide($request, $approval, $audit, 'REJECTED');
    }

    private function decide(Request $request, ApprovalRequest $approval, AuditWriter $audit, string $status): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('decide', $approval);
        $data = $request->validate(['reason' => [$status === 'REJECTED' ? 'required' : 'nullable', 'string', 'max:500']]);

        DB::transaction(function () use ($approval, $actor, $audit, $data, $status): void {
            $locked = ApprovalRequest::query()->whereKey($approval->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('decide', $locked);
            if ($locked->getAttribute('status') === $status && $locked->getAttribute('decided_by') === $actor->id) {
                return;
            }

            abort_unless($locked->getAttribute('status') === 'PENDING', 409, 'APPROVAL_ALREADY_DECIDED');
            $locked->update([
                'status' => $status,
                'decided_by' => $actor->id,
                'decided_at' => now(),
                'decision_note' => $data['reason'] ?? null,
            ]);
            $audit->record($actor, 'approval.decided', $locked, ['status' => $status], $data['reason'] ?? null);
            ScreenChanged::approval((int) $actor->outlet_id);
        });

        return back();
    }
}
