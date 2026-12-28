<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Identity\ApprovalRequest;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function cancellationFixture(bool $delivering = false): array
{
    $fixture = test()->createPilotOrder();
    ['outlet' => $outlet, 'order' => $order] = $fixture;
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID', 'payment_expires_at' => null, 'subtotal' => 60_000, 'grand_total' => 60_000]);
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $runner = User::factory()->staff($outlet, 'CASHIER')->create(['can_deliver' => true]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 25_000]);
    $item = $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'unit_base_price' => 25_000,
        'modifiers_total_per_unit' => 0, 'line_total' => 50_000, 'quantity' => 2, 'modifiers_snapshot' => [],
    ]);
    $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Espresso', 'unit_base_price' => 10_000,
        'modifiers_total_per_unit' => 0, 'line_total' => 10_000, 'quantity' => 1, 'modifiers_snapshot' => [],
    ]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    if ($delivering) {
        $ticket->update(['production_status' => 'READY', 'delivery_status' => 'DELIVERING', 'assigned_runner_id' => $runner->id, 'ready_at' => now()]);
    }

    return [...$fixture, ...compact('manager', 'runner', 'item', 'ticket')];
}

function requestPostpaidCancellation(Order $order, string $mode = 'FULL', array $items = [], string $key = 'cancel'): string
{
    return test()->postJson(route('pos.approvals'), [
        'order_public_id' => $order->public_id, 'request_type' => 'CANCELLATION', 'cancel_mode' => $mode,
        ...($mode === 'PARTIAL' ? ['cancel_items' => $items] : []), 'reason' => 'Pelanggan membatalkan minuman',
    ], ['Idempotency-Key' => $key])->assertOk()->json('public_id');
}

function cancellationDelivery(ProductionTicket $ticket, string $action, int $revision, ?string $approvalId = null): mixed
{
    if ($approvalId !== null) {
        return test()->postJson(route('delivery.tickets.resolve-withdrawal', $ticket), [
            'approval_id' => $approvalId, 'revision' => $revision, 'reason' => 'Nampan diperiksa di meja',
            'outcome' => $action === 'withdrawn' ? 'WITHDRAWN' : 'ALREADY_DELIVERED',
        ]);
    }

    return test()->postJson(route('delivery.tickets.action', ['ticket' => $ticket, 'action' => $action]), [
        'revision' => $revision, 'reason' => 'Nampan diperiksa di meja',
    ]);
}

it('applies partial cancellation once and carries the revised original-price total into POS payment', function () {
    ['order' => $order, 'item' => $item, 'ticket' => $ticket, 'cashier' => $cashier, 'manager' => $manager] = cancellationFixture();
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $lines = [['item_id' => $item->id, 'quantity' => 1]];
    $approval = requestPostpaidCancellation($order, 'PARTIAL', $lines);
    expect(requestPostpaidCancellation($order, 'PARTIAL', $lines))->toBe($approval);
    $this->get(route('pos.index', ['order' => $order->public_id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('selected.cancellationRequested', true)->etc());

    $this->actingAs($manager);
    $approve = route('manager.approvals.approve', $approval);
    $this->postJson($approve)->assertRedirect();
    $this->postJson($approve)->assertRedirect();
    expect($order->refresh()->grand_total)->toBe(35_000)
        ->and($item->refresh()->quantity)->toBe(1)
        ->and($ticket->items()->where('order_item_id', $item->id)->sole()->quantity)->toBe(1);
    $this->assertDatabaseHas('order_revisions', ['order_id' => $order->id, 'price_delta' => -25_000]);
    $this->assertDatabaseCount('order_revisions', 1);
    $this->assertDatabaseCount('refunds', 0);

    $this->actingAs($cashier)->postJson(route('pos.orders.start-payment', $order), ['method' => 'EDC_DEBIT'], ['Idempotency-Key' => 'collect-shortened'])
        ->assertOk()->assertJsonPath('amount_due', 35_000);
});

it('closes the full unpaid tab and its primary ticket after approval', function () {
    ['order' => $order, 'ticket' => $ticket, 'cashier' => $cashier, 'manager' => $manager] = cancellationFixture();
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $approval = requestPostpaidCancellation($order);
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'order_status' => 'CANCELLED', 'payment_status' => 'UNPAID', 'grand_total' => 0]);
    $this->assertDatabaseHas('production_tickets', ['id' => $ticket->id, 'production_status' => 'CANCELLED', 'delivery_status' => 'CANCELLED']);
    expect($order->items()->where('item_status', 'CANCELLED')->count())->toBe(2);
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseCount('refunds', 0);
});

it('holds delivery and collection until the active runner reports the physical outcome', function (string $mode, string $outcome, string $expectedStatus, int $total) {
    ['order' => $order, 'ticket' => $ticket, 'item' => $item, 'runner' => $runner, 'outlet' => $outlet, 'cashier' => $cashier, 'manager' => $manager] = cancellationFixture(delivering: true);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $approval = requestPostpaidCancellation($order, $mode, [['item_id' => $item->id, 'quantity' => 1]]);
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    expect($order->refresh()->grand_total)->toBe(60_000);
    $this->actingAs($cashier)->postJson(route('pos.orders.start-payment', $order), ['method' => 'EDC_DEBIT'], ['Idempotency-Key' => 'held'])
        ->assertConflict()->assertJsonPath('code', 'TICKET_WITHDRAWAL_PENDING');
    $otherRunner = User::factory()->staff($outlet, 'CASHIER')->create(['can_deliver' => true]);
    $this->actingAs($otherRunner);
    cancellationDelivery($ticket, $outcome, 2, $approval)->assertForbidden();
    $this->actingAs($runner)->get(route('delivery.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('tickets.0.withdrawalPending', true)->where('tickets.0.withdrawalItems.0.name', 'Latte')->etc());
    cancellationDelivery($ticket, 'deliver', 2)->assertConflict()->assertJsonPath('code', 'TICKET_WITHDRAWAL_PENDING');
    cancellationDelivery($ticket, $outcome, 1, $approval)->assertConflict()->assertJsonPath('code', 'CANCELLATION_CONFIRMATION_STALE');
    cancellationDelivery($ticket, $outcome, 2, $ticket->public_id)->assertConflict()->assertJsonPath('code', 'CANCELLATION_CONFIRMATION_STALE');
    cancellationDelivery($ticket, $outcome, 2, $approval)->assertNoContent();
    cancellationDelivery($ticket, 'deliver', 2)->assertConflict();

    $this->assertDatabaseHas('production_tickets', ['id' => $ticket->id, 'delivery_status' => $expectedStatus, 'pending_cancellation_approval_id' => null]);
    expect($order->refresh()->grand_total)->toBe($total);
    expect(ApprovalRequest::query()->where('public_id', $approval)->sole()->payload['cancellation_outcome'])
        ->toBe($outcome === 'withdrawn' ? 'APPLIED' : 'ALREADY_DELIVERED');
    $this->assertDatabaseCount('order_revisions', $outcome === 'withdrawn' ? 1 : 0);
    $this->assertDatabaseCount('refunds', 0);
})->with([
    ['PARTIAL', 'withdrawn', 'WAITING_PICKUP', 35_000],
    ['FULL', 'withdrawn', 'CANCELLED', 0],
    ['FULL', 'delivered-during-stop', 'DELIVERED', 60_000],
]);

it('rejects approval when delivery or payment took precedence', function (string $precedence) {
    ['order' => $order, 'runner' => $runner, 'ticket' => $ticket, 'cashier' => $cashier, 'manager' => $manager] = cancellationFixture(delivering: true);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $approval = requestPostpaidCancellation($order);
    if ($precedence === 'delivery') {
        $this->actingAs($runner);
        cancellationDelivery($ticket, 'deliver', 1)->assertNoContent();
    } else {
        $this->postJson(route('pos.orders.start-payment', $order), ['method' => 'EDC_DEBIT'], ['Idempotency-Key' => 'already-collecting'])->assertOk();
    }
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertConflict()->assertJsonPath('code', 'CANCELLATION_UNAVAILABLE');
    $this->assertDatabaseHas('approval_requests', ['public_id' => $approval, 'status' => 'PENDING']);
    $this->assertDatabaseCount('order_revisions', 0);
})->with(['delivery', 'payment']);

it('recalculates the remaining bill with its original tax base and rounding', function () {
    ['order' => $order, 'item' => $item, 'cashier' => $cashier, 'manager' => $manager] = cancellationFixture();
    $order->update([
        'pricing_snapshot' => ['service_charge_bps' => 500, 'tax_rate_bps' => 1000, 'tax_includes_service' => true, 'rounding_mode' => 'NEAREST_100'],
        'service_charge' => 3000, 'tax_amount' => 6300, 'grand_total' => 69300,
    ]);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $approval = requestPostpaidCancellation($order, 'PARTIAL', [['item_id' => $item->id, 'quantity' => 1]]);
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    $this->assertDatabaseHas('orders', [
        'id' => $order->id, 'subtotal' => 35000, 'service_charge' => 1750, 'tax_amount' => 3675,
        'rounding_adjustment' => -25, 'grand_total' => 40400,
    ]);
});

it('allows a manager to replace the active runner without lifting the withdrawal hold', function () {
    ['order' => $order, 'ticket' => $ticket, 'runner' => $runner, 'outlet' => $outlet, 'cashier' => $cashier, 'manager' => $manager] = cancellationFixture(delivering: true);
    $replacement = User::factory()->staff($outlet, 'BARISTA')->create(['can_deliver' => true]);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $approval = requestPostpaidCancellation($order);
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    $this->postJson(route('delivery.tickets.action', ['ticket' => $ticket, 'action' => 'takeover']), [
        'revision' => 2, 'staff_id' => $replacement->public_id, 'reason' => 'Pengantar awal tidak dapat melanjutkan',
    ])->assertNoContent();
    $this->actingAs($runner);
    cancellationDelivery($ticket, 'withdrawn', 3, $approval)->assertForbidden();
    $this->actingAs($replacement);
    cancellationDelivery($ticket, 'withdrawn', 2, $approval)->assertConflict();
    cancellationDelivery($ticket, 'withdrawn', 3, $approval)->assertNoContent();
    expect($order->refresh()->order_status)->toBe('CANCELLED');
});
