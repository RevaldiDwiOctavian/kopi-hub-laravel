<?php

namespace App\Domains\Ordering;

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Kitchen\ProductionTicket;
use App\Events\ScreenChanged;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Support\Facades\DB;

class OrderExceptions
{
    public function ensureWriteOff(Order $order): void
    {
        if ($order->payment_flow !== 'PAY_LATER_POSTPAID' || $order->order_status !== 'OPEN' || $order->payment_status !== 'UNPAID'
            || $order->payments()->whereIn('status', ['PENDING', 'IN_PROGRESS', 'NEEDS_REVIEW', 'CONFIRMED'])->exists()
            || ! ProductionTicket::query()->where('order_id', $order->id)->where('ticket_type', 'PRIMARY')->where('delivery_status', 'DELIVERED')->exists()) {
            throw new BusinessConflict('WRITE_OFF_UNAVAILABLE', 'Kerugian hanya dapat dicatat pada tagihan Bayar Belakangan yang telah diserahkan dan belum dibayar.');
        }
    }

    public function writeOff(Order $order, ApprovalRequest $approval, User $manager): void
    {
        $this->ensureWriteOff($order);
        $now = now();
        DB::table('bad_debt_write_offs')->insert([
            'outlet_id' => $order->outlet_id, 'order_id' => $order->id, 'approval_request_id' => $approval->id,
            'requested_by_user_id' => $approval->requested_by, 'approved_by_user_id' => $manager->id,
            'amount' => $order->grand_total, 'reason' => $approval->reason, 'approved_at' => $now,
        ]);
        $order->update(['order_status' => 'WRITTEN_OFF', 'payment_status' => 'WRITTEN_OFF', 'closed_at' => $now]);
        ScreenChanged::order($order);
    }

    /** @param list<array{item_id: int, quantity: int}> $requested
     * @return list<array{item_id: int, quantity: int, name: string}>
     */
    public function remakeItems(Order $order, array $requested): array
    {
        $this->deliveredTicket($order);
        $items = $order->items()->where('item_status', 'ACTIVE')->get()->keyBy('id');
        $result = [];
        foreach ($requested as $line) {
            $item = $items->get($line['item_id']);
            if ($item === null || $line['quantity'] > $item->quantity) {
                throw new BusinessConflict('REMAKE_ITEMS_CHANGED', 'Jumlah atau item yang akan diracik ulang tidak sesuai dengan pesanan.');
            }
            $result[] = [...$line, 'name' => $item->product_name_snapshot];
        }

        return $result;
    }

    public function remake(Order $order, ApprovalRequest $approval, User $manager): void
    {
        $parent = $this->deliveredTicket($order);
        $items = $this->remakeItems($order, $approval->payload['remake_items'] ?? []);
        if ($items === []) {
            throw new BusinessConflict('REMAKE_ITEMS_CHANGED', 'Ajukan item yang perlu diracik ulang.');
        }
        $ticket = ProductionTicket::query()->create([
            'outlet_id' => $order->outlet_id, 'order_id' => $order->id, 'table_id' => $order->table_id,
            'ticket_type' => 'REMAKE', 'parent_ticket_id' => $parent->id, 'approval_request_id' => $approval->id, 'queued_at' => now(),
        ]);
        foreach ($items as $item) {
            $ticket->items()->create(['order_item_id' => $item['item_id'], 'quantity' => $item['quantity']]);
        }
        $ticket->events()->create(['event_type' => 'CREATED', 'actor_user_id' => $manager->id, 'reason' => $approval->reason, 'metadata' => ['approval_request_id' => $approval->id]]);
        ScreenChanged::order($order, production: true);
    }

    private function deliveredTicket(Order $order): ProductionTicket
    {
        $ticket = ProductionTicket::query()->where('order_id', $order->id)->where('ticket_type', 'PRIMARY')->where('delivery_status', 'DELIVERED')->first();
        if ($ticket === null || ! in_array($order->order_status, ['OPEN', 'COMPLETED'], true)
            || in_array($order->payment_status, ['REFUNDED', 'REFUND_PENDING'], true)) {
            throw new BusinessConflict('REMAKE_UNAVAILABLE', 'Racik ulang memerlukan pesanan yang sudah diserahkan dan masih berlaku.');
        }

        return $ticket;
    }
}
