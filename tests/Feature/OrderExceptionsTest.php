<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Models\User;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('approves one delivered write-off or one partial remake without creating a payment', function (string $kind) {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID', 'payment_expires_at' => null]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 17500]);
    $item = $order->items()->create(['product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'quantity' => 2,
        'unit_base_price' => 17500, 'modifiers_total_per_unit' => 0, 'line_total' => 35000, 'modifiers_snapshot' => []]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $ticket->update(['production_status' => 'READY', 'delivery_status' => 'DELIVERED', 'delivered_at' => now()]);
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $remake = $kind === 'REMAKE';
    $approval = $this->postJson(route('pos.approvals'), [
        'order_public_id' => $order->public_id, 'request_type' => $kind, 'reason' => 'Pengecualian setelah penyerahan',
        ...($remake ? ['remake_items' => [['item_id' => $item->id, 'quantity' => 1]]] : []),
    ], ['Idempotency-Key' => 'delivered-exception'])->assertOk()->json('public_id');
    $this->assertDatabaseCount('production_tickets', 1);
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    $this->postJson(route('manager.approvals.approve', $approval))->assertRedirect();

    if ($remake) {
        $replacement = ProductionTicket::query()->where('ticket_type', 'REMAKE')->sole();
        expect($replacement->parent_ticket_id)->toBe($ticket->id)->and($replacement->items()->sole()->quantity)->toBe(1);
        foreach (['claim', 'ready', 'claim', 'deliver'] as $index => $action) {
            $route = $index < 2 ? 'kds.tickets.action' : 'delivery.tickets.action';
            $this->postJson(route($route, ['ticket' => $replacement, 'action' => $action]), ['revision' => $index + 1])->assertNoContent();
        }
        expect($replacement->refresh()->delivery_status)->toBe('DELIVERED');
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'order_status' => 'OPEN', 'payment_status' => 'UNPAID', 'grand_total' => 35000]);
    } else {
        $this->assertDatabaseCount('bad_debt_write_offs', 1);
        $this->assertDatabaseHas('bad_debt_write_offs', ['order_id' => $order->id, 'amount' => 35000]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'order_status' => 'WRITTEN_OFF', 'payment_status' => 'WRITTEN_OFF']);
        $this->actingAs($cashier)->postJson(route('pos.orders.start-payment', $order), ['method' => 'EDC_DEBIT'], ['Idempotency-Key' => 'late-collect'])->assertConflict();
    }
    $this->assertDatabaseCount('payments', 0);
})->with(['BAD_DEBT_WRITE_OFF', 'REMAKE']);
