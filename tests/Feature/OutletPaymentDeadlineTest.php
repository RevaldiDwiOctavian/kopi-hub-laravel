<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Ordering\Order;
use App\Domains\Ordering\PosCheckout;
use App\Domains\Payment\Payment;
use App\Domains\Payment\PosPayments;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('extends waiting deadlines from issue time and restores the default at the exact end without rewriting existing orders', function () {
    $at = CarbonImmutable::parse('2026-12-06 12:00:00+07:00');
    $this->travelTo($at);
    ['order' => $waiting, 'outlet' => $outlet, 'table' => $table, 'cashier' => $cashier] = $this->createPilotOrder();
    $outlet->update(['is_service_open' => true]);
    $active = Order::factory()->inOutlet($outlet, $table, 1)->create();
    $expired = Order::factory()->inOutlet($outlet, $table, 1)->create([
        'order_status' => 'EXPIRED', 'placed_at' => $at->subMinutes(20), 'payment_expires_at' => $at->subMinutes(5), 'closed_at' => $at,
    ]);
    app(PosPayments::class)->start($outlet, $active, $cashier, 'terminal', 'begin', 'EDC_DEBIT', null);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 35000]);
    $cart = [['product_id' => $product->public_id, 'quantity' => 1, 'notes' => null, 'modifier_option_ids' => []]];
    $checkout = app(PosCheckout::class);
    $create = function (string $key) use ($checkout, $outlet, $cashier, $table, $cart): Order {
        $quote = $checkout->quote($outlet, $cashier, $table->public_id, $cart);

        return $checkout->place($outlet, $cashier, $table->public_id, $cart, $quote['quote_token'], $key);
    };

    $this->travelTo($at->addMinutes(10));
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $this->postJson(route('pos.deadline.extend'), [
        'duration_minutes' => 30, 'period_minutes' => 15, 'reason' => 'Antrean panjang',
    ], ['Idempotency-Key' => 'extension-1'])->assertOk()->assertJsonPath('updated_orders', 1);
    expect($waiting->refresh()->payment_expires_at->equalTo($at->addMinutes(30)))->toBeTrue()
        ->and($active->refresh()->payment_expires_at->equalTo($at->addMinutes(15)))->toBeTrue()
        ->and($expired->refresh()->order_status)->toBe('EXPIRED');
    $this->get(route('pos.index', ['order' => $waiting->public_id]))->assertInertia(fn (AssertableInertia $page) => $page->where('deadlineWindow.current', 30)->where('selected.deadline', $waiting->payment_expires_at->toIso8601String())->etc());

    $this->travelTo($at->addMinutes(11));
    $retried = $this->postJson(route('pos.deadline.extend'), [
        'duration_minutes' => 30, 'period_minutes' => 15, 'reason' => 'Antrean panjang',
    ], ['Idempotency-Key' => 'extension-1'])->assertOk()->json('ends_at');
    expect(CarbonImmutable::parse($retried)->equalTo($at->addMinutes(25)))->toBeTrue();
    expect($create('during-extension')->payment_expires_at->equalTo($at->addMinutes(41)))->toBeTrue();
    $this->travelTo($at->addMinutes(25));
    expect($create('at-end')->payment_expires_at->equalTo($at->addMinutes(40)))->toBeTrue();
    expect($outlet->refresh()->pay_at_outlet_active_minutes)->toBe(30);
    $this->artisan('orders:expire-outlet-payments')->assertSuccessful();
    expect($outlet->refresh()->pay_at_outlet_active_minutes)->toBeNull()
        ->and($waiting->refresh()->payment_expires_at->equalTo($at->addMinutes(30)))->toBeTrue();
});

it('expires unpaid outlet orders and moves pending POS receipts to review without touching other flows', function () {
    ['order' => $unpaid, 'outlet' => $outlet, 'table' => $table, 'cashier' => $cashier] = $this->createPilotOrder();
    $pending = Order::factory()->inOutlet($outlet, $table, 1)->create();
    $postpaid = Order::factory()->inOutlet($outlet, $table, 1)->create(['payment_flow' => 'PAY_LATER_POSTPAID']);
    $qris = Order::factory()->inOutlet($outlet, $table, 1)->create(['payment_flow' => 'QRIS_PREPAID']);
    app(PosPayments::class)->start($outlet, $pending, $cashier, 'terminal', 'begin', 'EDC_CREDIT', null);

    $this->travelTo($unpaid->payment_expires_at);
    $this->artisan('orders:expire-outlet-payments')->assertSuccessful();
    expect($unpaid->refresh()->order_status)->toBe('EXPIRED')
        ->and($pending->refresh()->order_status)->toBe('OPEN')
        ->and($pending->payment_status)->toBe('NEEDS_REVIEW')
        ->and(Payment::query()->sole()->status)->toBe('NEEDS_REVIEW')
        ->and($postpaid->refresh()->order_status)->toBe('OPEN')
        ->and($qris->refresh()->order_status)->toBe('OPEN');
    $this->artisan('orders:expire-outlet-payments')->assertSuccessful();
    $this->assertDatabaseCount('audit_logs', 3);
    $this->assertDatabaseCount('production_tickets', 0);
});
