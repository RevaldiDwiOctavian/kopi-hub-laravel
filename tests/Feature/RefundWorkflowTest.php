<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Ordering\Order;
use App\Domains\Payment\Refund;
use App\Models\User;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

function refundFixture(bool $delivering = false, string $method = 'EDC_DEBIT'): array
{
    $fixture = test()->createPilotOrder();
    ['outlet' => $outlet, 'order' => $order, 'cashier' => $cashier] = $fixture;
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $runner = User::factory()->staff($outlet)->create(['can_deliver' => true]);
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID', 'subtotal' => 100000, 'grand_total' => 100000, 'payment_expires_at' => null]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Refund']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 50000]);
    $order->items()->create(['product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'quantity' => 2,
        'unit_base_price' => 50000, 'modifiers_total_per_unit' => 0, 'line_total' => 100000, 'modifiers_snapshot' => []]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    if ($delivering) {
        $ticket->update(['production_status' => 'READY', 'delivery_status' => 'DELIVERING', 'assigned_runner_id' => $runner->id]);
    }
    test()->actingAs($cashier)->withSession(['token_version' => 0])->withCredentials()->withCookie(config('session.cookie'), str_repeat('r', 40));
    $shift = $method === 'CASH' ? test()->postJson(route('pos.shifts.open'), ['opening_balance' => 0])->assertCreated()->json('public_id') : null;
    $attempt = test()->postJson(route('pos.orders.start-payment', $order), [
        'method' => $method, ...($shift === null ? [] : ['shift_id' => $shift]),
    ], ['Idempotency-Key' => 'sell'])->assertOk()->json('attempt_public_id');
    test()->postJson(route('pos.orders.confirm-payment', $order), [
        'attempt_public_id' => $attempt, 'method' => $method, 'amount_tendered' => 100000,
    ], ['Idempotency-Key' => 'confirm'])->assertOk();

    return [...$fixture, ...compact('manager', 'runner', 'ticket', 'attempt', 'shift')];
}

function requestRefundFor(Order $order, string $attempt, int $amount, string $key): string
{
    return test()->postJson(route('pos.approvals'), [
        'order_public_id' => $order->public_id, 'request_type' => 'REFUND', 'reason' => 'Pengembalian pada pelanggan',
        'payment_public_id' => $attempt, 'amount' => $amount, 'evidence' => 'Bukti pembayaran dari terminal',
    ], ['Idempotency-Key' => $key])->assertOk()->json('public_id');
}

it('reserves source funds once and records one evidenced non-cash payout', function () {
    ['order' => $order, 'attempt' => $attempt, 'manager' => $manager, 'cashier' => $cashier] = refundFixture();
    $first = requestRefundFor($order, $attempt, 70000, 'first');
    $second = requestRefundFor($order, $attempt, 50000, 'second');
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $first))->assertRedirect();
    $this->postJson(route('manager.approvals.approve', $first))->assertRedirect();
    $this->postJson(route('manager.approvals.approve', $second))->assertConflict()->assertJsonPath('code', 'REFUND_QUOTA_EXCEEDED');
    $refund = Refund::query()->sole();
    $this->actingAs($cashier);
    $start = route('pos.refunds.start', $refund);
    $ref = $this->postJson($start, [], ['Idempotency-Key' => 'payout'])->assertOk()->json('disbursement_reference');
    $this->postJson($start, [], ['Idempotency-Key' => 'payout'])->assertOk()->assertJsonPath('disbursement_reference', $ref);
    $this->postJson($start, [], ['Idempotency-Key' => 'another-attempt'])->assertConflict();
    $this->postJson(route('pos.refunds.disburse', $refund), ['disbursement_reference' => $ref, 'outcome' => 'COMPLETED'])->assertUnprocessable();
    $data = ['disbursement_reference' => $ref, 'outcome' => 'COMPLETED', 'evidence' => 'Reversal terminal 835'];
    $this->postJson(route('pos.refunds.disburse', $refund), $data)->assertOk()->assertJsonPath('status', 'COMPLETED');
    $this->postJson(route('pos.refunds.disburse', $refund), $data)->assertOk()->assertJsonPath('status', 'COMPLETED');
    $this->assertDatabaseCount('refunds', 1);
    $this->assertDatabaseCount('receipts', 1);
    expect($order->refresh()->payment_status)->toBe('PAID');
});

it('uses the actual cash shift and blocks its closure until an uncertain payout is resolved', function () {
    ['order' => $order, 'attempt' => $attempt, 'manager' => $manager, 'cashier' => $cashier, 'shift' => $morning] = refundFixture(method: 'CASH');
    $approval = requestRefundFor($order, $attempt, 100000, 'cash-refund');
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    $refund = Refund::query()->sole();
    $close = route('pos.shifts.close');
    $this->actingAs($cashier)->postJson($close, ['shift_id' => $morning, 'actual_cash_counted' => 100000])->assertOk();
    $start = route('pos.refunds.start', $refund);
    $this->postJson($start, ['shift_id' => $morning], ['Idempotency-Key' => 'old-shift'])->assertConflict()->assertJsonPath('code', 'DRAWER_NOT_OPEN');
    $afternoon = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 150000])->assertCreated()->json('public_id');
    $reference = $this->postJson($start, ['shift_id' => $afternoon], ['Idempotency-Key' => 'cash-first'])->assertOk()->json('disbursement_reference');
    $this->postJson(route('pos.refunds.resolve', $refund), ['disbursement_reference' => $reference, 'outcome' => 'STILL_UNCERTAIN', 'evidence' => 'Sesi POS putus'])->assertOk();
    $this->postJson($close, ['shift_id' => $afternoon, 'actual_cash_counted' => 150000])->assertConflict()->assertJsonPath('code', 'DRAWER_HAS_UNCERTAIN_CASH');
    $this->postJson(route('pos.refunds.resolve', $refund), ['disbursement_reference' => $reference, 'outcome' => 'NOT_DISBURSED', 'evidence' => 'Kas fisik utuh'])
        ->assertOk()->assertJsonPath('status', 'APPROVED_PENDING_DISBURSEMENT');
    $this->postJson($start, ['shift_id' => $afternoon], ['Idempotency-Key' => 'cash-first'])->assertConflict();
    $new = $this->postJson($start, ['shift_id' => $afternoon], ['Idempotency-Key' => 'cash-second'])->assertOk()->json('disbursement_reference');
    $this->postJson(route('pos.refunds.disburse', $refund), ['disbursement_reference' => $new, 'outcome' => 'COMPLETED', 'evidence' => 'Pelanggan menerima tunai'])->assertOk();
    $this->postJson($close, ['shift_id' => $afternoon, 'actual_cash_counted' => 50000])->assertOk()->assertJsonPath('expected', 50000)->assertJsonPath('variance', 0);
    expect($order->refresh()->payment_status)->toBe('REFUNDED');
});

it('reserves a paid cancellation and waits for the physical delivery result', function (string $outcome, string $status) {
    ['order' => $order, 'cashier' => $cashier, 'ticket' => $ticket, 'runner' => $runner, 'manager' => $manager] = refundFixture(delivering: true);
    $id = $this->postJson(route('pos.approvals'), [
        'request_type' => 'CANCELLATION', 'order_public_id' => $order->public_id, 'cancel_mode' => 'FULL', 'reason' => 'Hentikan penyerahan',
    ], ['Idempotency-Key' => 'cancel-paid'])->assertOk()->json('public_id');
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $id))->assertRedirect();
    $refund = Refund::query()->sole();
    expect($refund->status)->toBe('WAITING_WITHDRAWAL');
    $this->actingAs($cashier)->postJson(route('pos.refunds.start', $refund), [], ['Idempotency-Key' => 'too-soon'])->assertConflict();
    $this->actingAs($runner)->postJson(route('delivery.tickets.resolve-withdrawal', $ticket), [
        'approval_id' => $id, 'revision' => 2, 'outcome' => $outcome, 'reason' => 'Status penyerahan fisik',
    ])->assertNoContent();
    expect($refund->refresh()->status)->toBe($status);
    expect($order->refresh()->payment_status)->toBe($outcome === 'WITHDRAWN' ? 'REFUND_PENDING' : 'PAID');
})->with([
    ['WITHDRAWN', 'APPROVED_PENDING_DISBURSEMENT'],
    ['ALREADY_DELIVERED', 'VOIDED'],
]);

it('records a simulated terminal QRIS refund without a sale or a kitchen ticket', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'QRIS_PREPAID', 'order_status' => 'EXPIRED', 'payment_status' => 'NEEDS_REVIEW', 'closed_at' => now()]);
    $attempt = $order->payments()->create([
        'outlet_id' => $outlet->id, 'status' => 'NEEDS_REVIEW', 'method' => 'QRIS_GATEWAY', 'amount_due' => 35000,
        'verified_received_amount' => 35000, 'initiated_at' => now(), 'provider_paid_at' => now(),
        'receipt_disposition' => 'RECONCILIATION_ONLY', 'gateway_provider' => 'SIMULATOR',
        'merchant_attempt_ref' => 'SIM-TERMINAL-REFUND', 'gateway_reference_id' => 'SIM-TERMINAL-REFUND',
    ]);
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $this->actingAs($cashier)->withCredentials()->withCookie(config('session.cookie'), str_repeat('q', 40))->withSession(['token_version' => 0]);
    $approval = requestRefundFor($order, $attempt->public_id, 35000, 'terminal-return');
    $this->actingAs($manager)->postJson(route('manager.approvals.approve', $approval))->assertRedirect();
    $refund = Refund::query()->sole();
    $this->actingAs($cashier);
    $reference = $this->postJson(route('pos.refunds.start', $refund), [], ['Idempotency-Key' => 'return-qris'])->assertOk()->json('disbursement_reference');
    $this->postJson(route('pos.refunds.disburse', $refund), [
        'disbursement_reference' => $reference, 'outcome' => 'COMPLETED', 'evidence' => 'Reversal simulasi tercatat',
    ])->assertOk();
    expect($order->refresh()->order_status)->toBe('EXPIRED')
        ->and($attempt->refresh()->review_resolution)->toBe('REFUNDED');
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('production_tickets', 0);
});
