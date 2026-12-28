<?php

namespace App\Domains\Ordering;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Identity\AuditWriter;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Outlet\OutletPricingVersion;
use App\Domains\Payment\RefundWorkflow;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use App\Support\Money;
use App\Support\Rounding;
use Closure;
use Illuminate\Support\Facades\DB;

class CancelOrder
{
    public function __construct(private readonly AuditWriter $audit, private readonly RefundWorkflow $refunds) {}

    /** @param list<array{item_id: int, quantity: int}> $requested
     * @return array<string, mixed>
     */
    public function request(Order $order, string $mode, array $requested): array
    {
        $ticket = $this->ticket($order);
        $this->ensureEligible($order, $ticket);
        $active = $order->items()->where('item_status', 'ACTIVE')->get()->keyBy('id');
        if ($mode === 'FULL') {
            $requested = $active->values()->map(fn (OrderItem $item) => ['item_id' => $item->id, 'quantity' => $item->quantity])->all();
        }

        if ($requested === []) {
            throw new BusinessConflict('CANCELLATION_ITEMS_CHANGED', 'Tidak ada item aktif untuk dibatalkan.');
        }

        $lines = [];
        $reduction = 0;
        foreach ($requested as $line) {
            $item = $active->get($line['item_id']);
            if ($item === null || $line['quantity'] > $item->quantity) {
                throw new BusinessConflict('CANCELLATION_ITEMS_CHANGED', 'Jumlah atau status item berubah. Muat ulang pesanan.');
            }
            $lines[] = [
                ...$line,
                'original_quantity' => $item->quantity,
                'name' => $item->product_name_snapshot,
            ];
            $reduction += ($item->unit_base_price + $item->modifiers_total_per_unit) * $line['quantity'];
        }

        return [
            'cancellation_mode' => $mode,
            'cancellation_items' => $lines,
            'original_total' => $order->grand_total,
            'order_revision' => $this->revision($order),
            'source_payment_status' => $order->payment_status,
            'refund_proposed_amount' => $order->payment_status === 'PAID'
                ? (int) $order->grand_total - $this->totals($order, (int) $order->subtotal - $reduction)['grand_total'] : null,
        ];
    }

    public function approve(Order $order, ApprovalRequest $approval, User $manager): void
    {
        $ticket = $this->ticket($order);
        $this->ensureEligible($order, $ticket);
        $this->verifyPlan($order, $approval);
        if (($approval->payload['source_payment_status'] ?? 'UNPAID') !== $order->payment_status) {
            throw new BusinessConflict('CANCELLATION_UNAVAILABLE', 'Status pembayaran berubah sejak pengajuan. Ajukan ulang pembatalan.');
        }
        $withdrawal = $ticket->delivery_status === 'DELIVERING';
        if ($order->payment_status === 'PAID') {
            $payment = $order->payments()->where('status', 'CONFIRMED')->firstOrFail();
            $amount = (int) ($approval->payload['refund_proposed_amount'] ?? 0);
            if ($amount > 0) {
                $this->refunds->reserve($order, $approval, $payment, $manager, $amount, $withdrawal);
            }
        }

        if ($withdrawal) {
            $this->stop($ticket, $approval, $manager);
        } else {
            $this->apply($order, $ticket, $approval, $manager, false);
        }

        ScreenChanged::order($order, production: true);
    }

    public function stop(ProductionTicket $ticket, ApprovalRequest $approval, User $manager): void
    {
        $this->ticketEvent($ticket, $approval, $manager, 'STOP_REQUESTED', ['pending_cancellation_approval_id' => $approval->id]);
        $approval->update(['payload' => [...$approval->payload, 'cancellation_outcome' => 'WAITING_WITHDRAWAL']]);
    }

    /** @param (Closure(Order, ProductionTicket, ApprovalRequest, User, string): void)|null $applyCorrection */
    public function confirm(ProductionTicket $ticket, User $runner, string $approvalId, int $revision, bool $withdrawn, string $reason, ?Closure $applyCorrection = null): void
    {
        abort_unless($ticket->outlet_id === $runner->outlet_id, 404);

        DB::transaction(function () use ($ticket, $runner, $approvalId, $revision, $withdrawn, $reason, $applyCorrection): void {
            $order = Order::query()->whereKey($ticket->order_id)->lockForUpdate()->firstOrFail();
            $locked = $this->ticket($order);
            abort_unless($locked->is($ticket) && $locked->assigned_runner_id === $runner->id, 403);

            if ($locked->revision !== $revision || $locked->delivery_status !== 'DELIVERING'
                || $locked->table_id !== $order->table_id || $locked->pending_cancellation_approval_id === null) {
                throw new BusinessConflict('CANCELLATION_CONFIRMATION_STALE', 'Status atau tujuan antar sudah berubah. Muat ulang tiket.');
            }

            $approval = ApprovalRequest::query()->whereKey($locked->pending_cancellation_approval_id)
                ->where('status', 'APPROVED')->whereIn('request_type', ['CANCELLATION', 'TICKET_CORRECTION'])->lockForUpdate()->firstOrFail();
            if ($approval->public_id !== $approvalId) {
                throw new BusinessConflict('CANCELLATION_CONFIRMATION_STALE', 'Persetujuan pembatalan berubah. Muat ulang tiket.');
            }
            $this->ensureCancelable($order, resolvingWithdrawal: true);
            $this->verifyPlan($order, $approval);

            if ($withdrawn) {
                if ($approval->request_type === 'TICKET_CORRECTION' && ! $approval->payload['replace_after_refund']) {
                    if ($applyCorrection === null) {
                        throw new BusinessConflict('CORRECTION_DETAILS_REQUIRED', 'Koreksi tidak dapat diselesaikan.');
                    }
                    $applyCorrection($order, $locked, $approval, $runner, $reason);
                } else {
                    $this->apply($order, $locked, $approval, $runner, true, $reason);
                }
            } else {
                $this->ticketEvent($locked, $approval, $runner, 'DELIVERY_CONFIRMED_DURING_STOP', [
                    'pending_cancellation_approval_id' => null,
                    'delivery_status' => 'DELIVERED',
                    'delivered_at' => now(),
                ], $reason);
                $approval->update(['payload' => [...$approval->payload, 'cancellation_outcome' => 'ALREADY_DELIVERED']]);
            }
            $this->refunds->resolveWithdrawal($order, $approval, $runner, $withdrawn);
            if (! $withdrawn && $order->payment_status === 'PAID') {
                $order->update(['order_status' => 'COMPLETED', 'closed_at' => now()]);
            }

            ScreenChanged::order($order, production: true);
            ScreenChanged::approval((int) $order->outlet_id);
        });
    }

    private function apply(Order $order, ProductionTicket $ticket, ApprovalRequest $approval, User $actor, bool $withdrawn, ?string $reason = null): void
    {
        $before = $this->snapshot($order);
        foreach ($approval->payload['cancellation_items'] as $line) {
            $item = $order->items()->whereKey($line['item_id'])->firstOrFail();
            $ticketItem = $ticket->items()->where('order_item_id', $item->id)->sole();
            $remaining = $item->quantity - $line['quantity'];
            if ($remaining === 0) {
                $item->update(['item_status' => 'CANCELLED']);
                $ticketItem->update(['item_issue_status' => 'CANCELLED']);
            } else {
                $item->update([
                    'quantity' => $remaining,
                    'line_total' => ($item->unit_base_price + $item->modifiers_total_per_unit) * $remaining,
                ]);
                $ticketItem->update(['quantity' => $remaining]);
            }
        }

        $active = $order->items()->where('item_status', 'ACTIVE');
        $full = ! (clone $active)->exists();
        $totalBefore = (int) $order->grand_total;
        $totals = $this->totals($order, (int) $active->sum('line_total'));
        $order->update([
            ...$totals,
            ...($full ? ['order_status' => 'CANCELLED', 'closed_at' => now()] : []),
        ]);
        $hasIssue = $ticket->items()->where('item_issue_status', 'PROBLEM')->exists();
        $changes = ['pending_cancellation_approval_id' => null, 'has_issue' => $hasIssue];
        if (! $hasIssue) {
            $changes['issue_note'] = null;
        }
        if ($full) {
            $changes += ['production_status' => 'CANCELLED', 'delivery_status' => 'CANCELLED', 'assigned_runner_id' => null, 'cancelled_at' => now()];
        } elseif ($withdrawn) {
            $changes += ['delivery_status' => 'WAITING_PICKUP', 'assigned_runner_id' => null];
        }
        $this->ticketEvent($ticket, $approval, $actor, $withdrawn ? 'ITEMS_WITHDRAWN' : 'CANCELLED', $changes, $reason);
        $approval->update(['payload' => [...$approval->payload, 'cancellation_outcome' => 'APPLIED']]);

        DB::table('order_revisions')->insert([
            'order_id' => $order->id,
            'changed_by_user_id' => $actor->id,
            'approval_request_id' => $approval->id,
            'before_snapshot' => json_encode($before, JSON_THROW_ON_ERROR),
            'after_snapshot' => json_encode($this->snapshot($order), JSON_THROW_ON_ERROR),
            'price_delta' => $totals['grand_total'] - $totalBefore,
        ]);
    }

    /** @return array{subtotal:int, service_charge:int, tax_amount:int, rounding_adjustment:int, grand_total:int} */
    public function totals(Order $order, int $subtotal): array
    {
        $config = $order->pricing_snapshot ?? [];
        if (! isset($config['service_charge_bps'], $config['tax_rate_bps'], $config['tax_includes_service'], $config['rounding_mode'])) {
            $config = OutletPricingVersion::query()->where('outlet_id', $order->outlet_id)
                ->where('version', $order->pricing_config_version)->firstOrFail()
                ->only(['service_charge_bps', 'tax_rate_bps', 'tax_includes_service', 'rounding_mode']);
        }
        $price = PriceBreakdown::calculate(new Money($subtotal), (int) $config['service_charge_bps'], (int) $config['tax_rate_bps'],
            (bool) $config['tax_includes_service'], Rounding::from($config['rounding_mode']));

        return [
            'subtotal' => $price->subtotal->rupiah,
            'service_charge' => $price->serviceCharge->rupiah,
            'tax_amount' => $price->tax->rupiah,
            'rounding_adjustment' => $price->roundingAdjustment->rupiah,
            'grand_total' => $price->total->rupiah,
        ];
    }

    /** @return array<string, mixed> */
    private function snapshot(Order $order): array
    {
        return [
            ...$order->only(['order_status', 'subtotal', 'service_charge', 'tax_amount', 'rounding_adjustment', 'grand_total']),
            'items' => $order->items()->orderBy('id')->get(['id', 'quantity', 'line_total', 'item_status'])->toArray(),
        ];
    }

    public function verifyPlan(Order $order, ApprovalRequest $approval): void
    {
        if (! isset($approval->payload['cancellation_items'])
            || $approval->payload['original_total'] !== $order->grand_total
            || $approval->payload['order_revision'] !== $this->revision($order)) {
            throw new BusinessConflict('CANCELLATION_ITEMS_CHANGED', 'Tagihan berubah sejak pengajuan. Ajukan ulang pembatalan.');
        }
        $active = $order->items()->where('item_status', 'ACTIVE')->get()->keyBy('id');
        foreach ($approval->payload['cancellation_items'] as $line) {
            if ($active->get($line['item_id'])?->quantity !== $line['original_quantity']) {
                throw new BusinessConflict('CANCELLATION_ITEMS_CHANGED', 'Jumlah atau status item berubah. Ajukan ulang pembatalan.');
            }
        }
    }

    private function revision(Order $order): int
    {
        return (int) DB::table('order_revisions')->where('order_id', $order->id)->max('id');
    }

    private function ticket(Order $order): ProductionTicket
    {
        return ProductionTicket::query()->where('order_id', $order->id)->where('ticket_type', 'PRIMARY')->lockForUpdate()->firstOrFail();
    }

    private function ensureEligible(Order $order, ProductionTicket $ticket): void
    {
        $this->ensureCancelable($order);
        if (in_array($ticket->delivery_status, ['DELIVERED', 'CANCELLED'], true) || $ticket->pending_cancellation_approval_id !== null) {
            throw new BusinessConflict('CANCELLATION_UNAVAILABLE', 'Tiket sudah diserahkan, ditutup, atau sedang menunggu penarikan.');
        }
    }

    private function ensureCancelable(Order $order, bool $resolvingWithdrawal = false): void
    {
        $unpaidTab = $order->payment_flow === 'PAY_LATER_POSTPAID' && $order->payment_status === 'UNPAID';
        $settled = $order->payment_status === 'PAID' || ($resolvingWithdrawal && $order->payment_status === 'REFUND_PENDING');
        if ($order->order_status !== 'OPEN' || (! $unpaidTab && ! $settled)
            || $order->payments()->whereIn('status', ['IN_PROGRESS', 'NEEDS_REVIEW'])
                ->whereRaw("receipt_disposition IS DISTINCT FROM 'RECONCILIATION_ONLY'")->exists()) {
            throw new BusinessConflict('CANCELLATION_UNAVAILABLE', 'Status pesanan atau percobaan pembayaran tidak memungkinkan pembatalan.');
        }
    }

    /** @param array<string, mixed> $changes */
    private function ticketEvent(ProductionTicket $ticket, ApprovalRequest $approval, User $actor, string $event, array $changes, ?string $reason = null): void
    {
        $revision = $ticket->revision + 1;
        $ticket->update([...$changes, 'revision' => $revision]);
        $metadata = ['approval_request_id' => $approval->id, 'revision' => $revision, 'items' => $approval->payload['cancellation_items']];
        $reason ??= $approval->reason;
        $ticket->events()->create(['event_type' => $event, 'actor_user_id' => $actor->id, 'metadata' => $metadata, 'reason' => $reason]);
        $this->audit->record($actor, 'ticket.'.strtolower($event), $ticket, $metadata, $reason);
    }
}
