<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\OutletPricingVersion;
use App\Domains\Outlet\Table;
use App\Models\User;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia;

function checkoutFixture(bool $scan = true): array
{
    $outlet = Outlet::factory()->create(['is_service_open' => true, 'pay_later_enabled' => true, 'pay_later_max_amount' => 100_000]);
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $version = OutletPricingVersion::query()->create([
        'outlet_id' => $outlet->id, 'version' => 1, 'tax_rate_bps' => 1000, 'service_charge_bps' => 500,
        'tax_includes_service' => true, 'effective_from' => now(), 'created_by' => $manager->id,
    ]);
    $table = Table::query()->create(['outlet_id' => $outlet->id, 'table_number' => '07', 'qr_token' => bin2hex(random_bytes(32))]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 25_000]);
    $group = ModifierGroup::query()->create(['outlet_id' => $outlet->id, 'name' => 'Susu', 'min_select' => 1, 'max_select' => 1, 'is_required' => true]);
    $product->modifierGroups()->attach($group);
    $option = $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Oat', 'price_delta' => 4000]);
    $payload = [
        'payment_flow' => 'PAY_LATER_POSTPAID',
        'items' => [['product_id' => $product->public_id, 'quantity' => 1, 'notes' => 'Es sedikit', 'modifier_option_ids' => [(string) $option->id]]],
    ];

    if ($scan) {
        test()->get(route('tables.scan', $table->qr_token))->assertRedirect(route('guest.menu'));
    }

    return compact('outlet', 'table', 'product', 'version', 'option', 'payload');
}

function checkoutQuote(array $payload): string
{
    return test()->postJson(route('guest.orders.quote'), $payload)->assertOk()->json('quote_token');
}

function placeCheckout(array $payload, string $quote, ?string $key = null)
{
    return test()->postJson(route('guest.orders.store'), [...$payload, 'quote_token' => $quote], [
        'Idempotency-Key' => $key ?? (string) Str::uuid(),
    ]);
}

it('snapshots totals and only queues the unpaid postpaid flow', function (string $flow, bool $queues) {
    ['payload' => $payload] = checkoutFixture();
    $payload['payment_flow'] = $flow;
    $before = now();
    $quote = $this->postJson(route('guest.orders.quote'), $payload)->assertOk()
        ->assertJsonPath('pricing.subtotal', 29_000)
        ->assertJsonPath('pricing.tax_amount', 3045)
        ->assertJsonPath('pricing.grand_total', 33_495);
    $this->assertDatabaseCount('orders', 0);

    $accepted = placeCheckout($payload, $quote->json('quote_token'))->assertOk();
    $order = Order::query()->sole();
    expect($accepted->json('public_id'))->toBe($order->public_id)
        ->and($order->payment_status)->toBe('UNPAID')
        ->and($order->pricing_snapshot['tax_includes_service'])->toBeTrue()
        ->and($order->items()->sole()->modifiers_snapshot[0]['name'])->toBe('Oat');
    $this->assertDatabaseCount('payments', 0);
    $this->assertDatabaseCount('production_tickets', (int) $queues);

    if ($flow === 'PAY_AT_OUTLET_PREPAID') {
        expect($order->placed_at->between($before->subSecond(), now()))->toBeTrue()
            ->and($order->placed_at->diffInMinutes($order->payment_expires_at))->toBe(15.0);
    } else {
        expect($order->payment_expires_at)->toBeNull();
    }
})->with([
    ['PAY_LATER_POSTPAID', true],
    ['PAY_AT_OUTLET_PREPAID', false],
    ['QRIS_PREPAID', false],
]);

it('requires an explicit new confirmation after a price change and rejects sold out options', function () {
    ['product' => $product, 'option' => $option, 'payload' => $payload] = checkoutFixture();
    $quote = checkoutQuote($payload);
    $product->update(['base_price' => 30_000]);

    $revision = placeCheckout($payload, $quote)->assertConflict()
        ->assertJsonPath('code', 'CATALOG_CHANGED')->assertJsonPath('quote.pricing.subtotal', 34_000);
    $this->assertDatabaseCount('orders', 0);
    $this->assertDatabaseCount('production_tickets', 0);

    $option->update(['is_available' => false]);
    placeCheckout($payload, $revision->json('quote.quote_token'))->assertConflict()
        ->assertJsonPath('changes.0.reason', 'ITEM_OR_OPTIONS_UNAVAILABLE');
    $this->assertDatabaseCount('orders', 0);

    $option->update(['is_available' => true]);
    placeCheckout($payload, $revision->json('quote.quote_token'))->assertOk();
    $this->assertDatabaseHas('orders', ['subtotal' => 34_000]);
});

it('replays an accepted submission after its quote expires or service pauses with the same ticket', function () {
    ['outlet' => $outlet, 'payload' => $payload] = checkoutFixture();
    $quote = checkoutQuote($payload);
    $first = placeCheckout($payload, $quote, 'retry-same')->assertOk();
    $order = Order::query()->sole();
    $ticket = ProductionTicket::query()->sole();

    $this->travel(6)->minutes();
    $outlet->update(['is_service_open' => false]);
    placeCheckout($payload, $quote, 'retry-same')->assertOk()->assertJsonPath('public_id', $first->json('public_id'));
    $this->assertDatabaseCount('orders', 1);
    expect(app(QueuePrimaryTicket::class)->queue($order)->getKey())->toBe($ticket->getKey());
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseCount('ticket_items', 1);
    $this->assertDatabaseCount('ticket_events', 1);
    $payload['items'][0]['quantity'] = 2;
    placeCheckout($payload, $quote, 'retry-same')->assertConflict()->assertJsonPath('code', 'IDEMPOTENCY_CONFLICT');
});

it('enforces the configured pay later amount and active visit limits', function () {
    ['outlet' => $outlet, 'payload' => $payload] = checkoutFixture();
    $outlet->update(['pay_later_max_amount' => 1]);
    $this->postJson(route('guest.orders.quote'), $payload)->assertConflict()->assertJsonPath('code', 'PAY_LATER_AMOUNT_LIMIT');
    $outlet->update(['pay_later_max_amount' => 100_000, 'pay_later_enabled' => false]);
    $this->postJson(route('guest.orders.quote'), $payload)->assertConflict()->assertJsonPath('code', 'PAY_LATER_DISABLED');
    $outlet->update(['pay_later_enabled' => true]);

    for ($index = 0; $index < 3; $index++) {
        placeCheckout($payload, checkoutQuote($payload))->assertOk();
    }

    $this->postJson(route('guest.orders.quote'), $payload)->assertConflict()->assertJsonPath('code', 'PAY_LATER_SESSION_LIMIT');
    Order::query()->firstOrFail()->update(['payment_status' => 'PAID']);
    placeCheckout($payload, checkoutQuote($payload))->assertOk();
});

it('rejects a modified quote and gives another visit no access to the quote or tracker', function () {
    ['outlet' => $outlet, 'payload' => $payload, 'table' => $table] = checkoutFixture(scan: false);
    $this->postJson(route('guest.orders.quote'), $payload)->assertForbidden()->assertJsonPath('code', 'TABLE_SESSION_ENDED');
    $this->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $quote = checkoutQuote($payload);
    placeCheckout($payload, 'modified-'.$quote)->assertUnprocessable()->assertJsonPath('code', 'QUOTE_INVALID');
    $firstUrl = placeCheckout($payload, $quote)->assertOk()->json('tracker_url');
    placeCheckout($payload, $quote)->assertOk();

    $other = Table::query()->create(['outlet_id' => $outlet->id, 'table_number' => '09', 'qr_token' => bin2hex(random_bytes(32))]);
    $this->get(route('tables.scan', $other->qr_token))->assertRedirect();
    placeCheckout($payload, $quote)->assertUnprocessable()->assertJsonPath('code', 'QUOTE_INVALID');
    $this->get($firstUrl)->assertInertia(fn (AssertableInertia $page) => $page->component('GuestOrderTracker')
        ->where('order.paymentStatus', 'UNPAID')->where('order.productionStatus', 'QUEUED')
        ->where('order.tableNumber', '07')->has('history', 1)->etc());

    $this->flushSession();
    $this->get($firstUrl)->assertNotFound();
});
