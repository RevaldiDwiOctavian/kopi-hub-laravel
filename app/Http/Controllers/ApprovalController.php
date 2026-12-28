<?php

namespace App\Http\Controllers;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\CancelOrder;
use App\Domains\Ordering\Order;
use App\Domains\Ordering\OrderCorrection;
use App\Domains\Ordering\OrderExceptions;
use App\Domains\Payment\RefundWorkflow;
use App\Events\ScreenChanged;
use App\Http\Middleware\HandleIdempotencyKey;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApprovalController extends Controller
{
    public function store(Request $request, AuditWriter $audit, CancelOrder $cancellations, OrderExceptions $exceptions): RedirectResponse|JsonResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('operatePos', $actor->outlet()->firstOrFail());

        $data = $request->validate([
            'order_public_id' => ['required', 'ulid'],
            'request_type' => ['required', Rule::in(['TICKET_CORRECTION', 'CANCELLATION', 'REFUND', 'REMAKE', 'BAD_DEBT_WRITE_OFF'])],
            'reason' => ['required', 'string', 'max:500'],
            'cancel_mode' => ['required_if:request_type,CANCELLATION', 'prohibited_unless:request_type,CANCELLATION', Rule::in(['FULL', 'PARTIAL'])],
            'cancel_items' => ['required_if:cancel_mode,PARTIAL', 'prohibited_unless:cancel_mode,PARTIAL', 'array', 'list', 'min:1', 'max:100'],
            'cancel_items.*' => ['required', 'array:item_id,quantity'],
            'cancel_items.*.item_id' => ['required', 'integer', 'min:1', 'distinct'],
            'cancel_items.*.quantity' => ['required', 'integer', 'min:1'],
            'payment_public_id' => ['required_if:request_type,REFUND', 'prohibited_unless:request_type,REFUND', 'ulid'],
            'amount' => ['required_if:request_type,REFUND', 'prohibited_unless:request_type,REFUND', 'integer', 'min:1'],
            'evidence' => ['required_if:request_type,REFUND', 'prohibited_unless:request_type,REFUND', 'string', 'max:255'],
            'remake_items' => ['required_if:request_type,REMAKE', 'prohibited_unless:request_type,REMAKE', 'array', 'list', 'min:1', 'max:100'],
            'remake_items.*' => ['required', 'array:item_id,quantity'],
            'remake_items.*.item_id' => ['required', 'integer', 'min:1', 'distinct'],
            'remake_items.*.quantity' => ['required', 'integer', 'min:1'],
        ]);
        $lines = array_map(fn (array $line) => ['item_id' => (int) $line['item_id'], 'quantity' => (int) $line['quantity']], $data['cancel_items'] ?? $data['remake_items'] ?? []);
        usort($lines, fn (array $first, array $second) => $first['item_id'] <=> $second['item_id']);
        $details = match ($data['request_type']) {
            'CANCELLATION' => [$data['cancel_mode'], $lines],
            'REFUND' => [$data['payment_public_id'], (int) $data['amount'], $data['evidence']],
            'REMAKE' => $lines,
            'BAD_DEBT_WRITE_OFF' => [],
            default => null,
        };
        $fingerprint = $details === null ? null : hash('sha256', json_encode($details, JSON_THROW_ON_ERROR));

        $key = $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE);
        abort_unless(is_string($key), 422);

        $approval = DB::transaction(function () use ($actor, $data, $audit, $key, $lines, $fingerprint, $cancellations, $exceptions): ApprovalRequest {
            $order = Order::query()->where('outlet_id', $actor->outlet_id)
                ->where('public_id', $data['order_public_id'])->lockForUpdate()->firstOrFail();

            $existing = ApprovalRequest::query()->where('order_id', $order->getKey())
                ->where('requested_by', $actor->id)->where('payload->idempotency_key', $key)->first();

            if ($existing !== null) {
                abort_unless($existing->getAttribute('request_type') === $data['request_type']
                    && $existing->getAttribute('reason') === $data['reason']
                    && ($fingerprint === null || ($existing->payload['request_fingerprint'] ?? $existing->payload['cancellation_fingerprint'] ?? null) === $fingerprint), 409, 'IDEMPOTENCY_KEY_CONFLICT');

                return $existing;
            }

            $payload = ['idempotency_key' => $key];
            if ($data['request_type'] === 'CANCELLATION') {
                if (ApprovalRequest::query()->where('order_id', $order->id)->where('request_type', 'CANCELLATION')->where('status', 'PENDING')->exists()) {
                    throw new BusinessConflict('CANCELLATION_ALREADY_REQUESTED', 'Pesanan ini sudah memiliki pengajuan pembatalan.');
                }
                $payload += $cancellations->request($order, $data['cancel_mode'], $lines);
            }
            if ($data['request_type'] === 'REFUND') {
                $payment = $order->payments()->where('public_id', $data['payment_public_id'])->firstOrFail();
                $payload += ['payment_public_id' => $payment->public_id, 'amount' => (int) $data['amount'], 'evidence' => $data['evidence']];
            }
            if ($data['request_type'] === 'REMAKE') {
                $payload['remake_items'] = $exceptions->remakeItems($order, $lines);
            }
            if ($data['request_type'] === 'BAD_DEBT_WRITE_OFF') {
                $exceptions->ensureWriteOff($order);
            }
            if ($fingerprint !== null) {
                $payload['request_fingerprint'] = $fingerprint;
            }
            $approval = ApprovalRequest::query()->create([
                'outlet_id' => $actor->outlet_id,
                'order_id' => $order->getKey(),
                'requested_by' => $actor->id,
                'request_type' => $data['request_type'],
                'reason' => $data['reason'],
                'payload' => $payload,
            ]);
            $audit->record($actor, 'approval.requested', $approval, reason: $data['reason']);
            ScreenChanged::approval((int) $actor->outlet_id);

            return $approval;
        });

        if ($fingerprint !== null && $request->expectsJson()) {
            return response()->json(['public_id' => $approval->public_id, 'status' => $approval->status]);
        }

        return back();
    }

    public function approve(Request $request, ApprovalRequest $approval, AuditWriter $audit, CancelOrder $cancellations, RefundWorkflow $refunds, OrderExceptions $exceptions, OrderCorrection $corrections): RedirectResponse
    {
        return $this->decide($request, $approval, $audit, 'APPROVED', $cancellations, $refunds, $exceptions, $corrections);
    }

    public function reject(Request $request, ApprovalRequest $approval, AuditWriter $audit): RedirectResponse
    {
        return $this->decide($request, $approval, $audit, 'REJECTED');
    }

    private function decide(Request $request, ApprovalRequest $approval, AuditWriter $audit, string $status, ?CancelOrder $cancellations = null, ?RefundWorkflow $refunds = null, ?OrderExceptions $exceptions = null, ?OrderCorrection $corrections = null): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor instanceof User, 403);
        Gate::authorize('decide', $approval);
        $data = $request->validate(['reason' => [$status === 'REJECTED' ? 'required' : 'nullable', 'string', 'max:500']]);

        DB::transaction(function () use ($approval, $actor, $audit, $data, $status, $cancellations, $refunds, $exceptions, $corrections): void {
            $order = $status === 'APPROVED' && (in_array($approval->request_type, ['CANCELLATION', 'REFUND', 'REMAKE', 'BAD_DEBT_WRITE_OFF'], true)
                || isset($approval->payload['correction']))
                ? Order::query()->whereKey($approval->order_id)->lockForUpdate()->firstOrFail()
                : null;
            $locked = ApprovalRequest::query()->whereKey($approval->getKey())->lockForUpdate()->firstOrFail();
            Gate::authorize('decide', $locked);
            if ($locked->getAttribute('status') === $status && $locked->getAttribute('decided_by') === $actor->id) {
                return;
            }

            abort_unless($locked->getAttribute('status') === 'PENDING', 409, 'APPROVAL_ALREADY_DECIDED');
            if ($order !== null) {
                match ($locked->request_type) {
                    'CANCELLATION' => $cancellations?->approve($order, $locked, $actor),
                    'REFUND' => $refunds?->reserveRequested($order, $locked, $actor),
                    'REMAKE' => $exceptions?->remake($order, $locked, $actor),
                    'BAD_DEBT_WRITE_OFF' => $exceptions?->writeOff($order, $locked, $actor),
                    'TICKET_CORRECTION' => $corrections?->approve($order, $locked, $actor),
                };
            }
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
