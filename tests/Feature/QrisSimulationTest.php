<?php

use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\Order;
use App\Domains\Payment\Payment;
use Illuminate\Support\Facades\Http;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function simulatedQrisOrder(): Order
{
    ['order' => $order, 'table' => $table] = test()->createPilotOrder();
    $table->update(['qr_token' => str_repeat('a', 64)]);
    test()->get(route('tables.scan', $table->qr_token))->assertRedirect();
    $order->update([
        'guest_session_id' => GuestSession::query()->sole()->id,
        'payment_flow' => 'QRIS_PREPAID',
        'payment_expires_at' => null,
    ]);

    return $order;
}

it('starts and replays one simulated QRIS attempt and returns the same settlement on retry', function () {
    config(['services.qris_simulation.enabled' => true]);
    Http::preventStrayRequests();
    $this->freezeSecond();
    $order = simulatedQrisOrder();
    $start = route('guest.orders.qris.start', $order);
    $status = route('guest.orders.qris.show', $order);
    $paid = route('guest.orders.qris.simulate-paid', $order);

    $this->getJson($status)->assertNotFound();
    $this->postJson($start)->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
    $response = $this->postJson($start, ['amount' => 1], ['Idempotency-Key' => 'first'])
        ->assertOk()->assertJsonPath('simulated', true)->assertJsonPath('status', 'PENDING')
        ->assertJsonPath('amount', 35_000)->assertJsonPath('currency', 'IDR')
        ->assertJsonPath('expires_at', now()->addMinutes(15)->toIso8601String());
    $reference = $response->json('merchant_reference');
    $response->assertJsonPath('payload', 'KOPIHUB-SIMULATION:'.$reference);
    $this->postJson($start, [], ['Idempotency-Key' => 'second'])->assertOk()
        ->assertJsonPath('attempt_public_id', $response->json('attempt_public_id'))
        ->assertJsonPath('merchant_reference', $reference);
    $this->getJson($status)->assertOk()->assertJsonPath('status', 'PENDING');

    $receipt = $this->postJson($paid)->assertOk()->assertJsonPath('status', 'PAID')->assertJsonPath('paid_at', now()->toIso8601String())
        ->assertJsonPath('payload', null)->assertJsonPath('settlement_status', 'CONFIRMED')->json('receipt_public_id');
    expect($receipt)->not->toBeNull();
    $recordedAt = now()->toIso8601String();
    $this->travel(1)->minute();
    $this->postJson($paid)->assertOk()->assertJsonPath('paid_at', $recordedAt)->assertJsonPath('receipt_public_id', $receipt);
    $this->postJson(route('guest.orders.qris.reconcile', $order))->assertOk()->assertJsonPath('receipt_public_id', $receipt);
    $this->postJson($start, [], ['Idempotency-Key' => 'after-paid'])->assertOk()->assertJsonPath('receipt_public_id', $receipt);
    $this->getJson($status)->assertOk()->assertJsonPath('status', 'PAID')->assertJsonPath('receipt_public_id', $receipt);

    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseHas('payments', ['merchant_attempt_ref' => $reference, 'status' => 'CONFIRMED', 'receipt_disposition' => 'ORDER_SETTLEMENT']);
    $this->assertDatabaseHas('orders', ['id' => $order->id, 'payment_status' => 'PAID']);
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseCount('payment_webhook_events', 1);
});

it('resumes an interrupted initialization from the same reference and blocks payment at the exact expiry', function () {
    config(['services.qris_simulation.enabled' => true]);
    $this->freezeSecond();
    $order = simulatedQrisOrder();
    $attempt = $order->payments()->create([
        'outlet_id' => $order->outlet_id, 'method' => 'QRIS_GATEWAY', 'status' => 'PENDING', 'amount_due' => 35_000,
        'gateway_provider' => 'SIMULATOR', 'merchant_attempt_ref' => 'SIM-INTERRUPTED',
        'initiated_at' => now(), 'qris_expires_at' => now()->addMinutes(15),
    ]);
    $this->getJson(route('guest.orders.qris.show', $order))->assertOk()->assertJsonPath('status', 'CREATING');
    $this->postJson(route('guest.orders.qris.simulate-paid', $order))->assertConflict();
    $this->postJson(route('guest.orders.qris.start', $order), [], ['Idempotency-Key' => 'retry'])
        ->assertOk()->assertJsonPath('merchant_reference', 'SIM-INTERRUPTED')->assertJsonPath('attempt_public_id', $attempt->public_id);

    $this->travelTo($attempt->qris_expires_at);
    $this->getJson(route('guest.orders.qris.show', $order))->assertOk()
        ->assertJsonPath('status', 'EXPIRED')->assertJsonPath('payload', null);
    $this->postJson(route('guest.orders.qris.simulate-paid', $order))->assertConflict()->assertJsonPath('code', 'QRIS_SIMULATION_NOT_PAYABLE');
    $this->postJson(route('guest.orders.qris.start', $order), [], ['Idempotency-Key' => 'expired'])
        ->assertOk()->assertJsonPath('status', 'EXPIRED')->assertJsonPath('attempt_public_id', $attempt->public_id);
    $this->assertDatabaseCount('payments', 1);
});

it('hides the simulator unless enabled and only allows the browser owner of a QRIS order', function () {
    $order = simulatedQrisOrder();
    $start = route('guest.orders.qris.start', $order);
    $this->postJson($start, [], ['Idempotency-Key' => 'disabled'])->assertNotFound();

    config(['services.qris_simulation.enabled' => true]);
    $order->update(['payment_flow' => 'PAY_AT_OUTLET_PREPAID']);
    $this->postJson($start, [], ['Idempotency-Key' => 'wrong-flow'])->assertNotFound();
    $order->update(['payment_flow' => 'QRIS_PREPAID']);
    $this->postJson($start, [], ['Idempotency-Key' => 'owner'])->assertOk();
    $this->app->instance('env', 'production');
    try {
        $this->getJson(route('guest.orders.qris.show', $order))->assertNotFound();
    } finally {
        $this->app->instance('env', 'testing');
    }
    $this->flushSession();
    $this->postJson($start, [], ['Idempotency-Key' => 'foreign'])->assertNotFound();
    $this->getJson(route('guest.orders.qris.show', $order))->assertNotFound();
    $this->postJson(route('guest.orders.qris.simulate-paid', $order))->assertNotFound();
    $this->postJson(route('guest.orders.qris.reconcile', $order))->assertNotFound();

    expect(Payment::query()->sole()->provider_paid_at)->toBeNull();
});
