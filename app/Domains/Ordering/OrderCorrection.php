<?php

namespace App\Domains\Ordering;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditWriter;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Outlet\Outlet;
use App\Domains\Payment\RefundWorkflow;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

class OrderCorrection
{
    public function __construct(
        private readonly CheckoutPricing $pricing,
        private readonly CancelOrder $cancellations,
        private readonly RefundWorkflow $refunds,
        private readonly AuditWriter $audit,
    ) {}

    /** @param list<string> $options
     * @return array{approval_id:?string}
     */
    public function request(Outlet $outlet, Order $order, User $actor, int $itemId, array $options, ?string $notes, string $reason, string $key): array
    {
        abort_unless($outlet->id === $order->outlet_id, 404);
        sort($options);
        $digest = $this->pricing->digest([$itemId, $options, $notes, $reason]);

        return DB::transaction(function () use ($outlet, $order, $actor, $itemId, $options, $notes, $reason, $key, $digest): array {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $prior = ApprovalRequest::query()->where('order_id', $locked->id)->where('requested_by', $actor->id)
                ->where('request_type', 'TICKET_CORRECTION')->where('payload->idempotency_key', $key)->first();
            if ($prior !== null) {
                abort_unless(($prior->payload['digest'] ?? null) === $digest, 409, 'IDEMPOTENCY_KEY_CONFLICT');

                return ['approval_id' => $prior->public_id];
            }
            $priorRevision = DB::table('order_revisions')->where('order_id', $locked->id)->where('changed_by_user_id', $actor->id)
                ->where('after_snapshot->request_key', $key)->first();
            if ($priorRevision !== null) {
                abort_unless(data_get(json_decode($priorRevision->after_snapshot, true, flags: JSON_THROW_ON_ERROR), 'digest') === $digest, 409, 'IDEMPOTENCY_KEY_CONFLICT');

                return ['approval_id' => null];
            }

            $ticket = $this->ticket($locked);
            $item = $locked->items()->whereKey($itemId)->where('item_status', 'ACTIVE')->firstOrFail();
            $line = $this->line($outlet, $item, $options, $notes);
            $totals = $this->cancellations->totals($locked, (int) $locked->subtotal - $item->line_total + $line['line_total']);
            $patch = ['item' => $item->id, 'line' => $line, 'totals' => $totals, 'options' => $options, 'notes' => $notes, 'digest' => $digest, 'request_key' => $key];
            if ($totals['grand_total'] === $locked->grand_total && $ticket->production_status === 'QUEUED') {
                $this->apply($locked, $ticket, $actor, $patch, null, $reason);

                return ['approval_id' => null];
            }

            $replace = $locked->payment_status === 'PAID' && $totals['grand_total'] > $locked->grand_total;
            $payload = $this->cancellations->request($locked, $replace ? 'FULL' : 'PARTIAL', [['item_id' => $item->id, 'quantity' => $item->quantity]]);
            if (! $replace && $locked->payment_status === 'PAID') {
                $payload['refund_proposed_amount'] = max(0, (int) $locked->grand_total - $totals['grand_total']);
            }
            $approval = ApprovalRequest::query()->create([
                'outlet_id' => $locked->outlet_id, 'order_id' => $locked->id, 'requested_by' => $actor->id, 'request_type' => 'TICKET_CORRECTION', 'reason' => $reason,
                'payload' => [...$payload, 'idempotency_key' => $key, 'digest' => $digest, 'correction' => $patch,
                    'source_payment_status' => $locked->payment_status, 'replace_after_refund' => $replace],
            ]);
            $this->audit->record($actor, 'approval.requested', $approval, reason: $reason);
            ScreenChanged::approval((int) $locked->outlet_id);

            return ['approval_id' => $approval->public_id];
        });
    }

    public function approve(Order $order, ApprovalRequest $approval, User $manager): void
    {
        $patch = $approval->payload['correction'] ?? null;
        if ($patch === null || $approval->payload['source_payment_status'] !== $order->payment_status) {
            throw new BusinessConflict('CORRECTION_DETAILS_REQUIRED', 'Pengajuan perlu rincian koreksi dari POS.');
        }
        $this->cancellations->verifyPlan($order, $approval);
        $ticket = $this->ticket($order);
        $item = $order->items()->whereKey($patch['item'])->firstOrFail();
        $line = $this->line($manager->outlet()->firstOrFail(), $item, $patch['options'], $patch['notes']);
        if ($line != $patch['line']) {
            throw new BusinessConflict('CATALOG_CHANGED', 'Harga atau opsi berubah. Ajukan koreksi kembali.');
        }
        if ($approval->payload['replace_after_refund']) {
            $this->cancellations->approve($order, $approval, $manager);

            return;
        }
        $delta = (int) $order->grand_total - $patch['totals']['grand_total'];
        $withdrawal = $ticket->delivery_status === 'DELIVERING';
        if ($order->payment_status === 'PAID' && $delta > 0) {
            $this->refunds->reserve($order, $approval, $order->payments()->where('status', 'CONFIRMED')->firstOrFail(), $manager, $delta, $withdrawal);
        }
        if ($withdrawal) {
            $this->cancellations->stop($ticket, $approval, $manager);
            ScreenChanged::order($order, production: true);
        } else {
            $this->apply($order, $ticket, $manager, $patch, $approval, $approval->reason);
        }
    }

    public function applyWithdrawn(Order $order, ProductionTicket $ticket, ApprovalRequest $approval, User $runner, string $reason): void
    {
        $this->apply($order, $ticket, $runner, $approval->payload['correction'], $approval, $reason);
    }

    /** @param list<string> $options
     * @return array<string, mixed>
     */
    private function line(Outlet $outlet, OrderItem $item, array $options, ?string $notes): array
    {
        $priced = $this->pricing->price($outlet, [[
            'product_id' => $item->product->public_id, 'quantity' => $item->quantity, 'notes' => $notes, 'modifier_option_ids' => $options,
        ]])['items'][0];

        return [
            'notes' => $notes, 'modifiers_snapshot' => $priced['options'], 'modifiers_total_per_unit' => $priced['modifiers_total'],
            'line_total' => ($item->unit_base_price + $priced['modifiers_total']) * $item->quantity,
        ];
    }

    private function ticket(Order $order): ProductionTicket
    {
        $ticket = ProductionTicket::query()->where('order_id', $order->id)->where('ticket_type', 'PRIMARY')->lockForUpdate()->firstOrFail();
        if ($order->order_status !== 'OPEN' || ! in_array($order->payment_status, ['UNPAID', 'PAID'], true)
            || in_array($ticket->delivery_status, ['DELIVERED', 'CANCELLED'], true) || $ticket->pending_cancellation_approval_id !== null) {
            throw new BusinessConflict('CORRECTION_UNAVAILABLE', 'Pesanan tidak dapat dikoreksi pada status ini.');
        }

        return $ticket;
    }

    /** @param array<string, mixed> $patch */
    private function apply(Order $order, ProductionTicket $ticket, User $actor, array $patch, ?ApprovalRequest $approval, string $reason): void
    {
        $item = $order->items()->whereKey($patch['item'])->firstOrFail();
        $before = ['item' => $item->only(['id', 'notes', 'modifiers_snapshot', 'line_total']), 'grand_total' => $order->grand_total];
        $item->update($patch['line']);
        $order->update($patch['totals']);
        $ticket->items()->where('order_item_id', $item->id)->update(['item_issue_status' => 'OK', 'issue_reason' => null]);
        $hasIssue = $ticket->items()->where('item_issue_status', 'PROBLEM')->exists();
        $changes = ['revision' => $ticket->revision + 1, 'has_issue' => $hasIssue, 'pending_cancellation_approval_id' => null];
        if (! $hasIssue) {
            $changes['issue_note'] = null;
        }
        if ($ticket->production_status === 'READY') {
            $changes += [
                'production_status' => $ticket->claimed_by_barista_id === null ? 'QUEUED' : 'BREWING',
                'delivery_status' => 'NOT_READY', 'assigned_runner_id' => null, 'ready_at' => null,
            ];
        }
        $ticket->update($changes);
        if ($approval !== null) {
            $approval->update(['payload' => [...$approval->payload, 'cancellation_outcome' => 'APPLIED']]);
        }
        DB::table('order_revisions')->insert([
            'order_id' => $order->id, 'changed_by_user_id' => $actor->id, 'approval_request_id' => $approval?->id, 'customer_confirmed' => true,
            'before_snapshot' => json_encode($before, JSON_THROW_ON_ERROR),
            'after_snapshot' => json_encode($patch, JSON_THROW_ON_ERROR),
            'price_delta' => $patch['totals']['grand_total'] - $before['grand_total'],
        ]);
        $this->audit->record($actor, 'order.corrected', $order, ['item_id' => $item->id, 'revision' => $ticket->revision], $reason);
        ScreenChanged::order($order, production: true);
    }
}
