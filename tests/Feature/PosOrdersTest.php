<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\Product;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Table;
use App\Domains\Payment\Payment;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('finds the existing order and separates waiting, open tabs, reviews, and history by outlet', function () {
    ['order' => $waiting, 'outlet' => $outlet, 'cashier' => $cashier, 'table' => $table] = $this->createPilotOrder();
    ['order' => $hidden] = $this->createPilotOrder();
    $waiting->update(['short_code' => 'BUY25']);
    $hidden->update(['short_code' => 'BUY25']);
    $tab = Order::factory()->inOutlet($outlet, $table, 1)->create(['payment_flow' => 'PAY_LATER_POSTPAID', 'short_code' => 'TAB25']);
    $review = Order::factory()->inOutlet($outlet, $table, 1)->create(['order_status' => 'EXPIRED', 'short_code' => 'CHK25']);
    Payment::query()->create([
        'outlet_id' => $outlet->id, 'order_id' => $review->id, 'method' => 'EDC_CREDIT', 'status' => 'NEEDS_REVIEW',
        'amount_due' => 35_000, 'initiated_at' => now(),
    ]);
    Order::factory()->inOutlet($outlet, $table, 1)->create(['order_status' => 'CANCELLED', 'short_code' => 'OLD25']);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $this->get(route('pos.index', ['table' => $table->public_id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('CashierPos')->has('groups.waiting.orders', 1)->where('groups.waiting.orders.0.code', 'BUY25')
        ->has('groups.tabs.orders', 1)->where('groups.tabs.orders.0.id', $tab->public_id)
        ->has('groups.review.orders', 1)->where('groups.review.orders.0.method', 'EDC_CREDIT')
        ->has('groups.history.orders', 1)->where('groups.history.orders.0.code', 'OLD25')->etc());
    $this->get(route('pos.index', ['code' => 'buy25', 'order' => $waiting->public_id]))->assertInertia(fn (AssertableInertia $page) => $page
        ->has('groups.waiting.orders', 1)->where('groups.waiting.orders.0.id', $waiting->public_id)
        ->where('selected.id', $waiting->public_id)->where('selected.table', '07')->has('selected.placed_at')->etc());
    $this->get(route('pos.index', ['order' => $hidden->public_id]))->assertNotFound();
    $this->assertDatabaseCount('orders', 5);
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $this->actingAs($barista)->get(route('pos.index'))->assertForbidden();
});

it('quotes shared menu pricing and safely creates an unpaid order without a guest session or ticket', function () {
    ['outlet' => $outlet, 'cashier' => $cashier, 'table' => $table] = $this->createPilotOrder();
    $outlet->update(['is_service_open' => true]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $latte = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 25_000]);
    $group = ModifierGroup::query()->create(['outlet_id' => $outlet->id, 'name' => 'Susu', 'min_select' => 1, 'max_select' => 1]);
    $latte->modifierGroups()->attach($group);
    $option = $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Oat', 'price_delta' => 4000]);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $draft = ['table_id' => $table->public_id, 'items' => [['product_id' => $latte->public_id, 'quantity' => 2, 'notes' => 'Es sedikit', 'modifier_option_ids' => []]]];
    $this->postJson(route('pos.orders.quote'), $draft)->assertConflict()->assertJsonPath('changes.0.reason', 'ITEM_OR_OPTIONS_UNAVAILABLE');
    $draft['items'][0]['modifier_option_ids'] = [(string) $option->id];
    $quote = $this->postJson(route('pos.orders.quote'), $draft)->assertOk()->assertJsonPath('pricing.grand_total', 58_000)->json('quote_token');
    $latte->update(['base_price' => 26_000]);
    $submit = fn (string $token, array $cart = []) => $this->postJson(route('pos.orders.store'), [...($cart ?: $draft), 'quote_token' => $token],
        ['Idempotency-Key' => 'pos-draft']);
    $replacement = $submit($quote)->assertConflict()->assertJsonPath('quote.pricing.grand_total', 60_000)->json('quote.quote_token');
    $this->assertDatabaseCount('orders', 1);
    $placed = $submit($replacement)->assertOk();
    $submit($replacement)->assertOk()->assertJsonPath('public_id', $placed->json('public_id'));
    $record = Order::query()->where('public_id', $placed->json('public_id'))->sole();
    expect($record->created_by_user_id)->toBe($cashier->id)
        ->and($record->guest_session_id)->toBeNull()
        ->and($record->payment_status)->toBe('UNPAID')
        ->and($record->items()->sole()->modifiers_snapshot[0]['name'])->toBe('Oat');
    $this->assertDatabaseCount('orders', 2);
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseCount('production_tickets', 0);

    $foreign = $this->createPilotOrder()['table'];
    $this->postJson(route('pos.orders.quote'), [...$draft, 'table_id' => $foreign->public_id])->assertNotFound();
    $other = Table::query()->create(['outlet_id' => $outlet->id, 'table_number' => '09', 'qr_token' => bin2hex(random_bytes(32))]);
    $submit($replacement, [...$draft, 'table_id' => $other->public_id])->assertConflict()->assertJsonPath('code', 'IDEMPOTENCY_CONFLICT');
});
