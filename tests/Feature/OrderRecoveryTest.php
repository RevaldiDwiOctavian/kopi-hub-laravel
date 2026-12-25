<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\Product;
use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Table;
use App\Domains\Payment\Payment;
use App\Domains\Payment\PosPayments;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function orderRecoveryFixture(): array
{
    $fixture = test()->createPilotOrder();
    ['order' => $order, 'outlet' => $outlet, 'table' => $table] = $fixture;
    $outlet->update(['is_service_open' => true]);
    $qr = bin2hex(random_bytes(32));
    $table->update(['qr_token' => $qr]);
    test()->get(route('tables.scan', $qr))->assertRedirect();
    $visit = GuestSession::query()->sole();
    $order->update(['guest_session_id' => $visit->id]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 30_000]);
    $group = ModifierGroup::query()->create(['outlet_id' => $outlet->id, 'name' => 'Susu', 'min_select' => 1, 'max_select' => 1]);
    $product->modifierGroups()->attach($group);
    $option = $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Oat', 'price_delta' => 5000]);
    $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'quantity' => 1, 'notes' => 'Es sedikit',
        'unit_base_price' => 30_000, 'modifiers_total_per_unit' => 5000, 'line_total' => 35_000,
        'modifiers_snapshot' => [['id' => (string) $option->id, 'name' => 'Oat', 'price_delta' => 5000]],
    ]);
    $items = [['product_id' => $product->public_id, 'quantity' => 1, 'notes' => 'Es sedikit', 'modifier_option_ids' => [(string) $option->id]]];

    return [...$fixture, ...compact('product', 'option', 'items', 'visit')];
}

it('cancels the unpaid original and restores a draft that can be edited and linked to a replacement', function () {
    ['order' => $order, 'cashier' => $cashier, 'items' => $items, 'visit' => $visit] = orderRecoveryFixture();
    $cancel = route('guest.orders.cancel', $order);
    $this->get(route('guest.orders.show', $order))->assertInertia(fn (AssertableInertia $page) => $page->where('order.canCancel', true)->etc());
    $returned = $this->postJson($cancel)->assertOk()->json('recovery_url');
    $this->postJson($cancel)->assertOk()->assertJsonPath('recovery_url', $returned);
    expect($order->refresh()->order_status)->toBe('CANCELLED');
    $this->get($returned)->assertInertia(fn (AssertableInertia $page) => $page
        ->where('recovery.available', true)->where('recovery.lines.0.notes', 'Es sedikit')
        ->where('recovery.lines.0.options.0.name', 'Oat')->etc());

    $items[0]['quantity'] = 2;
    $token = $this->postJson(route('guest.orders.reorder-quote', $order), ['items' => $items])
        ->assertOk()->assertJsonPath('quote.pricing.grand_total', 70_000)->json('quote.quote_token');
    $data = ['items' => $items, 'quote_token' => $token];
    $new = $this->postJson(route('guest.orders.reorder', $order), $data, ['Idempotency-Key' => 'correction-1'])->assertOk()->json('replacement_id');
    $this->postJson(route('guest.orders.reorder', $order), $data, ['Idempotency-Key' => 'correction-repeat'])
        ->assertOk()->assertJsonPath('replacement_id', $new);
    $replacement = Order::query()->where('public_id', $new)->sole();
    expect($replacement->replaced_from_order_id)->toBe($order->id)
        ->and($replacement->replacement_reason)->toBe('CANCELLED_CORRECTION')
        ->and($replacement->guest_session_id)->toBe($visit->id)
        ->and($replacement->items()->sole()->quantity)->toBe(2);
    $this->actingAs($cashier)->withSession(['token_version' => 0])->postJson(route('pos.orders.start-payment', $order),
        ['method' => 'EDC_DEBIT'], ['Idempotency-Key' => 'old-code'])->assertConflict();
    $this->assertDatabaseCount('orders', 2);
    $this->assertDatabaseCount('production_tickets', 0);
});

it('prevents cancellation or reorder when there is a payment or a pending receipt', function (string $status) {
    ['order' => $order, 'outlet' => $outlet, 'items' => $items] = orderRecoveryFixture();
    Payment::query()->create([
        'outlet_id' => $outlet->id, 'order_id' => $order->id, 'method' => 'EDC_DEBIT', 'status' => $status,
        'amount_due' => 35_000, 'initiated_at' => now(),
    ]);
    $this->postJson(route('guest.orders.cancel', $order))->assertConflict()->assertJsonPath('code', 'ORDER_CANNOT_CANCEL');
    $order->update(['order_status' => 'EXPIRED', 'closed_at' => now()]);
    $this->postJson(route('guest.orders.reorder-quote', $order), ['items' => $items])->assertConflict()
        ->assertJsonPath('code', 'ORDER_RECOVERY_PAYMENT_BLOCKED');
    $this->assertDatabaseCount('orders', 1);
})->with(['IN_PROGRESS', 'NEEDS_REVIEW', 'CONFIRMED']);

it('shares the replacement between the cashier and the guest and pays the replacement only', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier, 'items' => $items, 'product' => $product, 'visit' => $visit] = orderRecoveryFixture();
    $order->update(['order_status' => 'EXPIRED', 'closed_at' => now()]);
    $guestQuote = $this->postJson(route('guest.orders.reorder-quote', $order), ['items' => $items])->assertOk()->json('quote.quote_token');
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $quoted = $this->postJson(route('pos.orders.reorder-quote', $order), ['items' => $items])->assertOk()->json('quote.quote_token');

    $product->update(['base_price' => 32_000]);
    $reviewed = $this->postJson(route('pos.orders.reorder', $order), ['items' => $items, 'quote_token' => $quoted],
        ['Idempotency-Key' => 'pos-reorder'])->assertConflict()->assertJsonPath('quote.pricing.grand_total', 37_000)->json('quote.quote_token');
    $id = $this->postJson(route('pos.orders.reorder', $order), ['items' => $items, 'quote_token' => $reviewed],
        ['Idempotency-Key' => 'pos-reorder'])->assertOk()->json('replacement_id');
    $this->postJson(route('guest.orders.reorder', $order), ['items' => $items, 'quote_token' => $guestQuote], ['Idempotency-Key' => 'guest-reorder'])
        ->assertOk()->assertJsonPath('replacement_id', $id);
    $replacement = Order::query()->where('public_id', $id)->sole();
    expect($replacement->guest_session_id)->toBe($visit->id)
        ->and($replacement->replaced_from_order_id)->toBe($order->id)
        ->and($replacement->replacement_reason)->toBe('EXPIRED_REORDER');
    $this->get(route('guest.orders.show', $replacement))->assertOk();
    $this->assertDatabaseCount('production_tickets', 0);

    $payments = app(PosPayments::class);
    $started = $payments->start($outlet, $replacement, $cashier, 'terminal', 'receive', 'EDC_DEBIT', null);
    $payments->confirm($outlet, $replacement, $cashier, 'terminal', $started['attempt_public_id'], 'EDC_DEBIT', 37_000, 'EDC receipt');
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseHas('production_tickets', ['order_id' => $replacement->id]);
    $this->assertDatabaseMissing('production_tickets', ['order_id' => $order->id]);
    expect($order->refresh()->order_status)->toBe('EXPIRED');
});

it('requires a new scan of the same active table after a guest visit ends and rejects sold-out options', function () {
    ['order' => $order, 'table' => $table, 'outlet' => $outlet, 'visit' => $visit, 'option' => $option, 'items' => $items] = orderRecoveryFixture();
    $order->update(['order_status' => 'EXPIRED', 'closed_at' => now()]);
    $visit->update(['status' => 'ENDED']);
    $url = route('guest.orders.reorder-quote', $order);
    $this->postJson($url, ['items' => $items])->assertForbidden();
    $another = Table::query()->create(['outlet_id' => $outlet->id, 'table_number' => '09', 'qr_token' => bin2hex(random_bytes(32))]);
    $this->get(route('tables.scan', $another->qr_token))->assertRedirect();
    $this->postJson($url, ['items' => $items])->assertForbidden();
    $this->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $option->update(['is_available' => false]);
    $this->postJson($url, ['items' => $items])->assertConflict()->assertJsonPath('code', 'CATALOG_CHANGED');
    $option->update(['is_available' => true]);
    $this->postJson($url, ['items' => $items])->assertOk();
    $this->flushSession();
    $this->postJson($url, ['items' => $items])->assertNotFound();
});
