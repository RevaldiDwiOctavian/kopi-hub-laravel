<?php

namespace App\Domains\Kitchen;

use App\Domains\Ordering\Order;
use App\Events\ScreenChanged;
use Illuminate\Support\Facades\DB;

class QueuePrimaryTicket
{
    public function queue(Order $order): ProductionTicket
    {
        return DB::transaction(function () use ($order): ProductionTicket {
            $locked = Order::query()->whereKey($order->getKey())->lockForUpdate()->firstOrFail();
            $existing = ProductionTicket::query()->where('order_id', $locked->getKey())
                ->where('ticket_type', 'PRIMARY')->first();

            if ($existing !== null) {
                return $existing;
            }

            abort_unless($locked->getAttribute('order_status') === 'OPEN'
                && ($locked->getAttribute('payment_flow') === 'PAY_LATER_POSTPAID'
                    || $locked->getAttribute('payment_status') === 'PAID'), 409);

            $ticket = ProductionTicket::query()->create([
                'outlet_id' => $locked->getAttribute('outlet_id'),
                'order_id' => $locked->getKey(),
                'table_id' => $locked->getAttribute('table_id'),
                'ticket_type' => 'PRIMARY',
                'queued_at' => now()->format('Y-m-d H:i:s.vP'),
            ]);

            foreach ($locked->items()->where('item_status', 'ACTIVE')->get() as $item) {
                $ticket->items()->create([
                    'order_item_id' => $item->getKey(),
                    'quantity' => $item->getAttribute('quantity'),
                ]);
            }

            $ticket->events()->create(['event_type' => 'CREATED', 'metadata' => []]);
            ScreenChanged::order($locked, production: true);

            return $ticket;
        });
    }
}
