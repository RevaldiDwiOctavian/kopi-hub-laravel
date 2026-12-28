<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('traces shift totals to receipts and cash movements and denies access from an unrelated outlet', function () {
    ['cashier' => $cashier, 'outlet' => $outlet, 'order' => $order] = $this->createPilotOrder();
    $this->actingAs($cashier)->withSession(['token_version' => 0])->withCredentials()->withCookie(config('session.cookie'), str_repeat('m', 40));
    $shift = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 100000])->assertCreated()->json('public_id');
    $this->postJson(route('pos.shifts.movements'), [
        'shift_id' => $shift, 'type' => 'CASH_OUT', 'amount' => 5000, 'reason' => 'Kas kecil',
    ], ['Idempotency-Key' => 'out'])->assertOk();
    $attempt = $this->postJson(route('pos.orders.start-payment', $order), [
        'method' => 'CASH', 'shift_id' => $shift,
    ], ['Idempotency-Key' => 'start'])->assertOk()->json('attempt_public_id');
    $this->postJson(route('pos.orders.confirm-payment', $order), [
        'attempt_public_id' => $attempt, 'method' => 'CASH', 'amount_tendered' => 35000,
    ], ['Idempotency-Key' => 'confirmed'])->assertOk();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $route = route('manager.reports.shifts', ['shift' => $shift]);
    $this->get($route)->assertForbidden();
    $this->actingAs($manager)->get($route)->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ManagerShiftReport')->where('report.cash.expected', 130000)->where('report.byMethod.CASH', 35000)
        ->where('report.payments.0.order', $order->public_id)->where('report.movements.0.amount', 5000)->etc());
    ['outlet' => $foreign] = $this->createPilotOrder();
    $this->actingAs(User::factory()->staff($foreign, 'MANAGER')->create())->get($route)->assertNotFound();
});
