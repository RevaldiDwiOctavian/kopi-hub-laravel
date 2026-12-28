<?php

namespace App\Domains\Kitchen;

use App\Domains\Identity\AuditWriter;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Table;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class TicketWorkflow
{
    public function __construct(private readonly AuditWriter $audit) {}

    /** @param array<string, mixed> $data */
    public function kitchen(ProductionTicket $ticket, User $actor, string $action, array $data): void
    {
        $this->mutate($ticket, $actor, $data['revision'], function (ProductionTicket $locked) use ($actor, $action, $data): void {
            $state = $locked->getAttribute('production_status');
            $owner = $locked->getAttribute('claimed_by_barista_id');

            if ($action === 'claim') {
                $this->require($state === 'QUEUED' && $owner === null, 'TICKET_ALREADY_CLAIMED', 'Tiket sudah diambil.');
                $this->change($locked, $actor, [
                    'production_status' => 'BREWING',
                    'claimed_by_barista_id' => $actor->id,
                    'brewing_started_at' => now(),
                ], 'CLAIMED', ['to' => $actor->id]);

                return;
            }

            $this->require($state === 'BREWING', 'TICKET_NOT_BREWING', 'Tiket tidak sedang diracik.');

            if ($action === 'takeover') {
                $target = $this->replacement($actor, $data['staff_id'], 'operateBar');
                $this->require($owner !== $target->id, 'ASSIGNMENT_UNCHANGED', 'Pilih barista pengganti.');
                $this->change($locked, $actor, ['claimed_by_barista_id' => $target->id],
                    'CLAIMED', ['mode' => 'TAKEOVER', 'from' => $owner, 'to' => $target->id], $data['reason']);

                return;
            }

            abort_unless($owner === $actor->id, 403);

            if ($action === 'flag-issue') {
                $item = $locked->items()->whereKey($data['item_id'])->firstOrFail();
                $this->require($item->getAttribute('item_issue_status') === 'OK', 'ITEM_ALREADY_FLAGGED', 'Status item sudah berubah.');
                $item->update(['item_issue_status' => 'PROBLEM', 'issue_reason' => $data['reason']]);
                $this->change($locked, $actor, ['has_issue' => true, 'issue_note' => $data['reason']],
                    'ISSUE_FLAGGED', ['ticket_item_id' => $item->getKey()], $data['reason']);

                return;
            }

            $this->require(! $locked->items()->where('item_issue_status', 'PROBLEM')->exists(),
                'TICKET_HAS_UNRESOLVED_ISSUE', 'Selesaikan item bermasalah sebelum menandai tiket siap.');
            $this->change($locked, $actor, [
                'production_status' => 'READY', 'delivery_status' => 'WAITING_PICKUP', 'ready_at' => now(),
                'has_issue' => false, 'issue_note' => null,
            ], 'READY');
        });
    }

    /** @param array<string, mixed> $data */
    public function delivery(ProductionTicket $ticket, User $actor, string $action, array $data): void
    {
        $this->mutate($ticket, $actor, $data['revision'], function (ProductionTicket $locked, Order $order) use ($actor, $action, $data): void {
            $state = $locked->getAttribute('delivery_status');
            $owner = $locked->getAttribute('assigned_runner_id');

            if ($action === 'claim') {
                $this->require($locked->getAttribute('production_status') === 'READY' && $state === 'WAITING_PICKUP' && $owner === null,
                    'TICKET_ALREADY_CLAIMED', 'Tiket ini sudah diambil atau belum siap.');
                $this->change($locked, $actor, ['delivery_status' => 'DELIVERING', 'assigned_runner_id' => $actor->id],
                    'RUNNER_CLAIMED', ['to' => $actor->id]);

                return;
            }

            $this->require($state === 'DELIVERING', 'TICKET_NOT_DELIVERING', 'Tiket tidak sedang diantar.');

            if ($action !== 'takeover') {
                abort_unless($owner === $actor->id, 403);
            }

            if ($action === 'handoff' || $action === 'takeover') {
                $target = $this->replacement($actor, $data['staff_id'], 'deliver');
                $this->require($owner !== $target->id, 'ASSIGNMENT_UNCHANGED', 'Pilih pengantar pengganti.');
                $this->change($locked, $actor, ['assigned_runner_id' => $target->id], 'RUNNER_HANDOFF',
                    ['mode' => $action === 'takeover' ? 'TAKEOVER' : 'HANDOFF', 'from' => $owner, 'to' => $target->id], $data['reason']);

                return;
            }

            if ($action === 'return-ready') {
                $this->change($locked, $actor, ['delivery_status' => 'WAITING_PICKUP', 'assigned_runner_id' => null],
                    'RETURNED_TO_READY', ['from' => $owner], $data['reason']);

                return;
            }

            $this->require($locked->getAttribute('table_id') === $order->getAttribute('table_id'),
                'DELIVERY_DESTINATION_CHANGED', 'Tujuan pesanan berubah. Muat ulang layar.');
            $this->change($locked, $actor, ['delivery_status' => 'DELIVERED', 'delivered_at' => now()],
                'DELIVERED', ['table_id' => $locked->getAttribute('table_id')]);

            if ($locked->getAttribute('ticket_type') === 'PRIMARY' && $order->getAttribute('order_status') === 'OPEN'
                && $order->getAttribute('payment_status') === 'PAID') {
                $order->update(['order_status' => 'COMPLETED', 'closed_at' => now()]);
            }
        }, allowPendingWithdrawal: $action === 'takeover');
    }

    public function move(ProductionTicket $ticket, User $actor, int $revision, string $destination, string $reason): void
    {
        $this->mutate($ticket, $actor, $revision, function (ProductionTicket $locked, Order $order) use ($actor, $destination, $reason): void {
            $this->require($locked->getAttribute('ticket_type') === 'PRIMARY'
                && ! in_array($locked->getAttribute('delivery_status'), ['DELIVERED', 'CANCELLED'], true),
                'TICKET_ALREADY_CLOSED', 'Tujuan pesanan tidak dapat dipindahkan.');
            $table = Table::query()->where('outlet_id', $actor->outlet_id)->where('public_id', $destination)
                ->where('is_active', true)->lockForUpdate()->firstOrFail();
            $previous = $order->getAttribute('table_id');
            $this->require($previous !== $table->getKey(), 'DESTINATION_UNCHANGED', 'Pilih meja tujuan yang berbeda.');
            $order->update(['table_id' => $table->getKey()]);
            $this->change($locked, $actor, ['table_id' => $table->getKey()], 'TABLE_MOVED',
                ['from' => $previous, 'to' => $table->getKey()], $reason);
        });
    }

    /** @param Closure(ProductionTicket, Order): void $action */
    private function mutate(ProductionTicket $ticket, User $actor, int $revision, Closure $action, bool $allowPendingWithdrawal = false): void
    {
        abort_unless($ticket->getAttribute('outlet_id') === $actor->outlet_id, 404);

        DB::transaction(function () use ($ticket, $revision, $action, $allowPendingWithdrawal): void {
            $order = Order::query()->whereKey($ticket->getAttribute('order_id'))->lockForUpdate()->firstOrFail();
            $locked = ProductionTicket::query()->whereKey($ticket->getKey())->lockForUpdate()->firstOrFail();
            $this->require($locked->getAttribute('revision') === $revision, 'TICKET_CHANGED', 'Tiket sudah berubah. Muat ulang layar.');
            $this->require($allowPendingWithdrawal || $locked->getAttribute('pending_cancellation_approval_id') === null,
                'TICKET_WITHDRAWAL_PENDING', 'Tiket sedang menunggu hasil penarikan.');
            $this->require($order->getAttribute('order_status') === 'OPEN'
                || ($locked->getAttribute('ticket_type') === 'REMAKE' && $order->getAttribute('order_status') === 'COMPLETED'),
                'TICKET_ALREADY_CLOSED', 'Pesanan sudah ditutup.');

            $action($locked, $order);
            ScreenChanged::order($order, production: true);
        });
    }

    private function replacement(User $actor, string $publicId, string $ability): User
    {
        $outlet = $actor->outlet()->firstOrFail();
        $replacement = User::query()->where('outlet_id', $outlet->getKey())->where('public_id', $publicId)->firstOrFail();
        $this->require(Gate::forUser($replacement)->allows($ability, $outlet), 'STAFF_CANNOT_TAKE_TICKET', 'Staf pengganti tidak berwenang.');

        return $replacement;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $metadata
     */
    private function change(ProductionTicket $ticket, User $actor, array $attributes, string $event, array $metadata = [], ?string $reason = null): void
    {
        $revision = (int) $ticket->getAttribute('revision') + 1;
        $ticket->update([...$attributes, 'revision' => $revision]);
        $metadata['revision'] = $revision;
        $ticket->events()->create([
            'event_type' => $event, 'actor_user_id' => $actor->id, 'reason' => $reason, 'metadata' => $metadata,
        ]);
        $this->audit->record($actor, 'ticket.'.strtolower($event), $ticket, $metadata, $reason);
    }

    private function require(bool $condition, string $code, string $message): void
    {
        if (! $condition) {
            throw new BusinessConflict($code, $message);
        }
    }
}
