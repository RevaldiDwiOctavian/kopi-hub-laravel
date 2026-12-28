<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Payment\Payment;
use App\Domains\Payment\Receipt;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function qrisCheckoutForSettlement(): Order
{
    ['table' => $table, 'outlet' => $outlet] = test()->createPilotOrder();
    $outlet->update(['is_service_open' => true]);
    $table->update(['qr_token' => str_repeat('c', 64)]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 35000]);
    test()->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $cart = [
        'payment_flow' => 'QRIS_PREPAID',
        'items' => [['product_id' => $product->public_id, 'quantity' => 2, 'modifier_option_ids' => []]],
    ];
    $quote = test()->postJson(route('guest.orders.quote'), $cart)->assertOk()->json('quote_token');
    $orderId = test()->postJson(route('guest.orders.store'), [...$cart, 'quote_token' => $quote], ['Idempotency-Key' => 'qris-order'])
        ->assertOk()->json('public_id');

    return Order::query()->where('public_id', $orderId)->sole();
}

function startQrisForSettlement(Order $order): Payment
{
    test()->postJson(route('guest.orders.qris.start', $order), [], ['Idempotency-Key' => 'qris-start'])->assertOk();

    return $order->payments()->sole();
}

it('settles a timely simulated payment observed late and exposes its actual items through the receipt and KDS ticket', function () {
    config(['services.qris_simulation.enabled' => true]);
    $this->freezeSecond();
    $order = qrisCheckoutForSettlement();
    $attempt = startQrisForSettlement($order);
    $this->postJson(route('guest.orders.qris.reconcile', $order))->assertOk()->assertJsonPath('status', 'PENDING');
    $this->assertDatabaseCount('payment_webhook_events', 0);

    $paidAt = $attempt->qris_expires_at->subSecond();
    $attempt->update(['provider_paid_at' => $paidAt]);
    $order->update(['payment_status' => 'NEEDS_REVIEW']);
    $this->travelTo($attempt->qris_expires_at->addMinute());
    $this->getJson(route('guest.orders.qris.show', $order))->assertOk()->assertJsonPath('settlement_status', 'PENDING');
    $this->postJson(route('guest.orders.qris.reconcile', $order))->assertOk()->assertJsonPath('settlement_status', 'CONFIRMED');

    $this->get(route('guest.orders.receipt', $order))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('DigitalReceipt')->where('snapshot.items.0.name', 'Latte')->where('snapshot.items.0.quantity', 2)
        ->where('snapshot.payment.method', 'QRIS_GATEWAY')->where('snapshot.pricing.grand_total', 70000)
        ->where('snapshot.payment.confirmed_at', $paidAt->toIso8601String())->etc());
    $ticket = DB::table('production_tickets')->where('order_id', $order->id)->sole();
    $this->assertDatabaseHas('ticket_items', ['production_ticket_id' => $ticket->id, 'order_item_id' => $order->items()->sole()->id, 'quantity' => 2]);
    $this->assertDatabaseHas('payment_webhook_events', ['gateway_reference_id' => $attempt->gateway_reference_id, 'processing_status' => 'PROCESSED']);
    $barista = User::factory()->staff(Outlet::query()->whereKey($order->outlet_id)->firstOrFail(), 'BARISTA')->create();
    $this->actingAs($barista)->withSession(['token_version' => 0])
        ->get(route('kds.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ProductionBoard')->has('tickets', 1)->where('tickets.0.id', $ticket->public_id)
        ->where('tickets.0.production', 'QUEUED')->where('tickets.0.items.0.name', 'Latte')->etc());
});

it('records funds for review without fulfillment for an ineligible order', function (string $scenario) {
    config(['services.qris_simulation.enabled' => true]);
    $this->freezeSecond();
    $order = qrisCheckoutForSettlement();
    $attempt = startQrisForSettlement($order);
    $receivedAt = now();

    match ($scenario) {
        'expired order' => $order->update(['order_status' => 'EXPIRED', 'closed_at' => now()]),
        'cancelled order' => $order->update(['order_status' => 'CANCELLED', 'closed_at' => now()]),
        'wrong amount' => $attempt->update(['amount_due' => 60000]),
        'late payment' => $receivedAt = $attempt->qris_expires_at,
    };
    $this->travelTo($receivedAt);
    $attempt->update(['provider_paid_at' => $receivedAt]);
    $reconcile = route('guest.orders.qris.reconcile', $order);
    $this->postJson($reconcile)->assertOk()->assertJsonPath('settlement_status', 'NEEDS_REVIEW')->assertJsonPath('receipt_public_id', null);
    $this->postJson($reconcile)->assertOk()->assertJsonPath('settlement_status', 'NEEDS_REVIEW');

    $this->assertDatabaseHas('orders', ['id' => $order->id, 'order_status' => $order->order_status, 'payment_status' => 'NEEDS_REVIEW']);
    $this->assertDatabaseHas('payments', ['id' => $attempt->id, 'receipt_disposition' => 'RECONCILIATION_ONLY', 'verified_received_amount' => $attempt->amount_due]);
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('production_tickets', 0);
    $this->assertDatabaseCount('payment_webhook_events', 1);
})->with(['expired order', 'cancelled order', 'wrong amount', 'late payment']);

it('keeps the original settlement when a second distinct simulated payment is received', function () {
    config(['services.qris_simulation.enabled' => true]);
    $this->freezeSecond();
    $order = qrisCheckoutForSettlement();
    $first = startQrisForSettlement($order);
    $receipt = $this->postJson(route('guest.orders.qris.simulate-paid', $order))->assertOk()
        ->assertJsonPath('settlement_status', 'CONFIRMED')->json('receipt_public_id');
    $second = $order->payments()->create([
        'outlet_id' => $order->outlet_id, 'method' => 'QRIS_GATEWAY', 'status' => 'PENDING', 'amount_due' => 70000,
        'gateway_provider' => 'SIMULATOR', 'merchant_attempt_ref' => 'SIM-SECOND', 'gateway_reference_id' => 'SIM-SECOND',
        'initiated_at' => now(), 'provider_paid_at' => now(), 'qris_expires_at' => now()->addMinutes(15),
    ]);

    $this->postJson(route('guest.orders.qris.reconcile', $order))->assertOk()
        ->assertJsonPath('settlement_status', 'NEEDS_REVIEW')->assertJsonPath('receipt_public_id', null);

    expect($first->receipt()->sole()->public_id)->toBe($receipt);
    $this->assertDatabaseHas('payments', ['id' => $second->id, 'status' => 'NEEDS_REVIEW', 'receipt_disposition' => 'RECONCILIATION_ONLY']);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'PAID']);
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseCount('payment_webhook_events', 2);
});

it('keeps verified simulated evidence after a failed write and completes settlement only once on retry', function () {
    config(['services.qris_simulation.enabled' => true]);
    $this->freezeSecond();
    $order = qrisCheckoutForSettlement();
    $attempt = startQrisForSettlement($order);
    $conflicting = Receipt::query()->create([
        'order_id' => $order->id, 'outlet_id' => $order->outlet_id, 'payment_id' => $attempt->id,
        'issued_at' => now(), 'receipt_number' => 'TEST-EXISTING', 'receipt_snapshot' => [],
    ]);

    $this->postJson(route('guest.orders.qris.simulate-paid', $order))->assertInternalServerError();
    $this->assertDatabaseHas('payment_webhook_events', ['processing_status' => 'RECEIVED']);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'UNPAID']);
    $this->assertDatabaseHas('payments', ['id' => $attempt->id, 'status' => 'PENDING']);
    $this->assertDatabaseCount('production_tickets', 0);
    expect($attempt->refresh()->provider_paid_at)->not->toBeNull();
    $conflicting->delete();

    $retry = route('guest.orders.qris.reconcile', $order);
    $receipt = $this->postJson($retry)->assertOk()->assertJsonPath('settlement_status', 'CONFIRMED')->json('receipt_public_id');
    expect($receipt)->not->toBeNull();
    $this->postJson($retry)->assertOk()->assertJsonPath('receipt_public_id', $receipt);
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseCount('payment_webhook_events', 1);
});
