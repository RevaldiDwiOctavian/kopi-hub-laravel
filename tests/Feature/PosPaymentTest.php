<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\ProductionTicket;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Domains\Payment\Payment;
use App\Domains\Payment\Receipt;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function posTerminal(string $name): void
{
    test()->withCredentials()->withCookie(config('session.cookie'), str_repeat($name, 40))->withSession(['token_version' => 0]);
}

function startPosPayment(Order $order, array $payload, string $key = 'start-pos')
{
    return test()->postJson(route('pos.orders.start-payment', $order), $payload, ['Idempotency-Key' => $key]);
}

function confirmPosPayment(Order $order, string $attempt, int $amount, string $method = 'CASH', ?string $proof = null)
{
    return test()->postJson(route('pos.orders.confirm-payment', $order), [
        'attempt_public_id' => $attempt, 'method' => $method, 'amount_tendered' => $amount, 'external_proof_ref' => $proof,
    ], ['Idempotency-Key' => 'confirm-pos']);
}

it('collects cash once across two sessions and records net cash, change, a receipt and one ticket', function () {
    ['order' => $order, 'cashier' => $cashier, 'outlet' => $outlet] = $this->createPilotOrder();
    $order->update(['subtotal' => 38_000, 'grand_total' => 38_000]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 38_000]);
    $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'quantity' => 1, 'modifiers_snapshot' => [],
        'unit_base_price' => 38000, 'modifiers_total_per_unit' => 0, 'line_total' => 38000, 'notes' => 'Es sedikit',
    ]);

    $this->actingAs($cashier);
    posTerminal('a');
    $shift = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 100_000])->assertCreated()->json('public_id');
    $cash = ['method' => 'CASH', 'shift_id' => $shift];
    $started = startPosPayment($order, $cash)->assertOk()->assertJsonPath('can_collect', true)
        ->assertJsonPath('amount_due', 38_000)->assertJsonPath('drawer_code', 'MAIN')->json('attempt_public_id');
    startPosPayment($order, $cash, 'other-tab')->assertOk()->assertJsonPath('can_collect', false)->assertJsonPath('attempt_public_id', $started);
    $this->postJson(route('pos.shifts.close'), ['shift_id' => $shift, 'actual_cash_counted' => 100_000])
        ->assertConflict()->assertJsonPath('code', 'DRAWER_HAS_UNCERTAIN_CASH');

    posTerminal('b');
    startPosPayment($order, ['method' => 'EDC_DEBIT'], 'other-terminal')->assertOk()
        ->assertJsonPath('attempt_public_id', $started)->assertJsonPath('can_confirm', false)->assertJsonPath('method', 'CASH');
    confirmPosPayment($order, $started, 50_000)->assertConflict()->assertJsonPath('code', 'PAYMENT_OTHER_TERMINAL');
    $this->get(route('pos.index', ['order' => $order->public_id]))->assertInertia(fn (AssertableInertia $page) => $page->where('paymentAttempt.can_confirm', false)->etc());

    posTerminal('a');
    confirmPosPayment($order, $started, 37_999)->assertUnprocessable()->assertJsonValidationErrors('amount_tendered');
    $paid = confirmPosPayment($order, $started, 50_000)->assertOk()->assertJsonPath('status', 'CONFIRMED')->assertJsonPath('change_amount', 12_000);
    confirmPosPayment($order, $started, 50_000)->assertOk()->assertJsonPath('receipt_public_id', $paid->json('receipt_public_id'));
    posTerminal('b');
    confirmPosPayment($order, $started, 50_000)->assertOk()->assertJsonPath('receipt_public_id', $paid->json('receipt_public_id'));
    confirmPosPayment($order, $started, 55_000)->assertConflict()->assertJsonPath('code', 'PAYMENT_ALREADY_CONFIRMED');
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseCount('ticket_items', 1);
    $receipt = Receipt::query()->sole();
    expect($receipt->receipt_snapshot['items'][0]['notes'])->toBe('Es sedikit')
        ->and($receipt->receipt_snapshot['payment']['amount_due'])->toBe(38_000)
        ->and($receipt->receipt_snapshot['table_number'])->toBe('07');
    $this->postJson(route('pos.shifts.close'), ['shift_id' => $shift, 'actual_cash_counted' => 138_000])
        ->assertOk()->assertJsonPath('expected', 138_000);
});

it('requires an open drawer and rejects a new payment at the exact prepaid deadline', function () {
    ['order' => $order, 'cashier' => $cashier] = $this->createPilotOrder();
    $this->actingAs($cashier);
    posTerminal('a');
    startPosPayment($order, ['method' => 'CASH'])->assertUnprocessable()->assertJsonValidationErrors('shift_id');
    $id = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 0])->assertCreated()->json('public_id');
    $this->postJson(route('pos.shifts.close'), ['shift_id' => $id, 'actual_cash_counted' => 0])->assertOk();
    startPosPayment($order, ['method' => 'CASH', 'shift_id' => $id])->assertConflict()->assertJsonPath('code', 'DRAWER_NOT_OPEN');
    $this->travelTo($order->payment_expires_at);
    startPosPayment($order, ['method' => 'EDC_DEBIT'])->assertConflict()->assertJsonPath('code', 'PAYMENT_DEADLINE_REACHED');
    $this->assertDatabaseCount('payments', 0);
});

it('accepts matching evidence after the cutoff if the owning terminal started in time', function () {
    ['order' => $order, 'cashier' => $cashier] = $this->createPilotOrder();
    $this->actingAs($cashier);
    posTerminal('c');
    $this->travelTo($order->payment_expires_at->subSecond());
    $started = startPosPayment($order, ['method' => 'STATIC_QRIS_POS'])->assertOk()->assertJsonPath('can_collect', true)->json('attempt_public_id');
    $this->travelTo($order->payment_expires_at->addSecond());
    confirmPosPayment($order, $started, 34_999, 'STATIC_QRIS_POS', 'Bukti-01')->assertUnprocessable();
    confirmPosPayment($order, $started, 35_000, 'STATIC_QRIS_POS', 'Bukti-01')->assertOk()->assertJsonPath('status', 'CONFIRMED');
    $this->assertDatabaseHas('payments', ['cash_shift_id' => null, 'external_proof_ref' => 'Bukti-01', 'method' => 'STATIC_QRIS_POS']);
    $this->assertDatabaseCount('production_tickets', 1);
});

it('holds a disconnected attempt for review when another terminal checks after expiry', function () {
    ['order' => $order, 'cashier' => $cashier] = $this->createPilotOrder();
    $this->actingAs($cashier);
    posTerminal('a');
    $shift = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 10_000])->assertCreated()->json('public_id');
    $attempt = startPosPayment($order, ['method' => 'CASH', 'shift_id' => $shift])->assertOk()->json('attempt_public_id');
    $this->travelTo($order->payment_expires_at->addSecond());
    posTerminal('b');
    startPosPayment($order, ['method' => 'EDC_DEBIT'])->assertOk()->assertJsonPath('status', 'NEEDS_REVIEW')
        ->assertJsonPath('attempt_public_id', $attempt)->assertJsonPath('can_collect', false);
    posTerminal('a');
    confirmPosPayment($order, $attempt, 35_000)->assertConflict()->assertJsonPath('code', 'PAYMENT_REVIEW_REQUIRED');
    $this->postJson(route('pos.shifts.close'), ['shift_id' => $shift, 'actual_cash_counted' => 10_000])->assertConflict();
    expect(Payment::query()->sole()->status)->toBe('NEEDS_REVIEW');
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('production_tickets', 0);
});

it('settles an already delivered pay-later order without making another production ticket', function () {
    ['order' => $order, 'cashier' => $cashier] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID', 'payment_expires_at' => null]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $ticket->update(['production_status' => 'READY', 'delivery_status' => 'DELIVERED', 'delivered_at' => now()]);
    $this->actingAs($cashier);
    posTerminal('a');
    $attempt = startPosPayment($order, ['method' => 'EDC_CREDIT'])->assertOk()->json('attempt_public_id');
    confirmPosPayment($order, $attempt, 35_000, 'EDC_CREDIT')->assertOk()->assertJsonPath('status', 'CONFIRMED');
    expect($order->refresh()->order_status)->toBe('COMPLETED')->and(ProductionTicket::query()->sole()->id)->toBe($ticket->id);
    $this->assertDatabaseCount('receipts', 1);
});

it('does not allow POS collection for QRIS orders or access to another outlet attempt or drawer', function () {
    ['order' => $order, 'cashier' => $cashier] = $this->createPilotOrder();
    ['order' => $foreign, 'cashier' => $other] = $this->createPilotOrder();
    $this->actingAs($other);
    posTerminal('b');
    $drawerId = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 0])->assertCreated()->json('public_id');
    $this->actingAs($cashier);
    posTerminal('a');
    startPosPayment($foreign, ['method' => 'EDC_DEBIT'])->assertNotFound();
    startPosPayment($order, ['method' => 'CASH', 'shift_id' => $drawerId])->assertNotFound();
    $order->update(['payment_flow' => 'QRIS_PREPAID']);
    startPosPayment($order, ['method' => 'EDC_DEBIT'])->assertConflict()->assertJsonPath('code', 'POS_PAYMENT_UNAVAILABLE');
    $this->assertDatabaseCount('payments', 0);
});
