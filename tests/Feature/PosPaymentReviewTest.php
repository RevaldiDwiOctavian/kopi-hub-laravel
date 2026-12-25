<?php

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Payment\Payment;
use App\Domains\Payment\PosPayments;
use App\Domains\Shift\DrawerOperations;
use App\Models\User;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('settles a reviewed attempt only with matching timely evidence and replays the same decision', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $reviewer = User::factory()->staff($outlet)->create();
    $this->travelTo($order->payment_expires_at->subSecond());
    $started = app(PosPayments::class)->start($outlet, $order, $cashier, 'original-terminal', 'start', 'EDC_DEBIT', null);
    $receivedAt = now()->toIso8601String();
    $this->travelTo($order->payment_expires_at->addSecond());
    $this->artisan('orders:expire-outlet-payments')->assertSuccessful();
    $data = [
        'attempt_public_id' => $started['attempt_public_id'], 'decision' => 'CONFIRMED_PAID',
        'evidence' => 'Bukti debit cocok dengan tagihan dan waktu penerimaan.', 'amount_received' => 35000,
        'received_at' => $receivedAt, 'external_proof_ref' => 'EDC-123',
    ];
    $this->actingAs($reviewer)->withSession(['token_version' => 0]);
    $this->postJson(route('pos.orders.resolve-review', $order), [...$data, 'amount_received' => 30000], ['Idempotency-Key' => 'wrong-amount'])->assertUnprocessable();
    $this->postJson(route('pos.orders.resolve-review', $order), [...$data, 'received_at' => now()->toIso8601String()], ['Idempotency-Key' => 'late-funds'])
        ->assertConflict()->assertJsonPath('code', 'PAYMENT_CANNOT_SETTLE');
    $this->assertDatabaseCount('receipts', 0);
    $this->postJson(route('pos.orders.resolve-review', $order), $data, ['Idempotency-Key' => 'verified'])
        ->assertOk()->assertJsonPath('resolution', 'CONFIRMED_PAID');
    $this->postJson(route('pos.orders.resolve-review', $order), $data, ['Idempotency-Key' => 'verified'])
        ->assertOk()->assertJsonPath('payment_status', 'PAID');
    $this->postJson(route('pos.orders.resolve-review', $order), [...$data, 'evidence' => 'Bukti berbeda'], ['Idempotency-Key' => 'verified'])
        ->assertConflict()->assertJsonPath('code', 'IDEMPOTENCY_CONFLICT');
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('production_tickets', 1);
    $this->assertDatabaseHas('payments', ['review_resolved_by' => $reviewer->id, 'review_resolution' => 'CONFIRMED_PAID']);
});

it('keeps uncertainty on hold and only releases a verified no-funds case', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $payments = app(PosPayments::class);
    $drawer = app(DrawerOperations::class)->open($outlet, $cashier, 'MAIN', 100_000);
    $started = $payments->start($outlet, $order, $cashier, 'origin', 'first', 'CASH', $drawer->public_id);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $data = ['attempt_public_id' => $started['attempt_public_id'], 'decision' => 'STILL_UNCERTAIN', 'evidence' => 'Perangkat terputus sebelum hasil dicatat.'];
    $this->postJson(route('pos.orders.resolve-review', $order), $data, ['Idempotency-Key' => 'hold'])
        ->assertOk()->assertJsonPath('payment_status', 'NEEDS_REVIEW');
    $this->postJson(route('pos.shifts.close'), ['shift_id' => $drawer->public_id, 'actual_cash_counted' => 100_000])
        ->assertConflict()->assertJsonPath('code', 'DRAWER_HAS_UNCERTAIN_CASH');
    expect($payments->start($outlet, $order, $cashier, 'other', 'no-new', 'EDC_DEBIT', null)['can_collect'])->toBeFalse();

    $this->postJson(route('pos.orders.resolve-review', $order), [...$data, 'decision' => 'RELEASED_UNPAID', 'evidence' => 'Hitung kas sesuai; pelanggan masih memegang uang.'], ['Idempotency-Key' => 'release'])
        ->assertOk()->assertJsonPath('payment_status', 'UNPAID')->assertJsonPath('order_status', 'OPEN');
    $second = $payments->start($outlet, $order, $cashier, 'other', 'retry', 'EDC_DEBIT', null);
    expect($second['attempt_public_id'])->not->toBe($started['attempt_public_id']);
    $this->travelTo($order->payment_expires_at);
    $this->artisan('orders:expire-outlet-payments')->assertSuccessful();
    $this->postJson(route('pos.orders.resolve-review', $order), [
        'attempt_public_id' => $second['attempt_public_id'], 'decision' => 'RELEASED_UNPAID', 'evidence' => 'Gateway EDC mencatat dana nihil.',
    ], ['Idempotency-Key' => 'second-release'])->assertOk()->assertJsonPath('order_status', 'EXPIRED');
    $this->assertDatabaseCount('receipts', 0);
});

it('refers verified cash on a terminal order to one manager approval and keeps the order terminal', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $drawer = app(DrawerOperations::class)->open($outlet, $cashier, 'MAIN', 100_000);
    $started = app(PosPayments::class)->start($outlet, $order, $cashier, 'original', 'start', 'CASH', $drawer->public_id);
    $order->update(['order_status' => 'CANCELLED', 'payment_status' => 'NEEDS_REVIEW', 'closed_at' => now()]);
    Payment::query()->sole()->update(['status' => 'NEEDS_REVIEW']);
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $data = [
        'attempt_public_id' => $started['attempt_public_id'], 'decision' => 'REFUND_REQUIRED', 'evidence' => 'Dana tunai fisik terverifikasi, pesanan dibatalkan.',
        'amount_received' => 35000, 'received_at' => now()->toIso8601String(),
    ];
    $this->postJson(route('pos.orders.resolve-review', $order), $data, ['Idempotency-Key' => 'refund-referral'])
        ->assertOk()->assertJsonPath('order_status', 'CANCELLED')->assertJsonPath('resolution', 'REFUND_REQUIRED');
    $this->postJson(route('pos.orders.resolve-review', $order), $data, ['Idempotency-Key' => 'refund-referral'])->assertOk();
    expect(ApprovalRequest::query()->sole()->payload)->toMatchArray(['payment_id' => Payment::query()->sole()->id, 'amount' => 35000]);
    $this->assertDatabaseHas('payments', ['receipt_disposition' => 'RECONCILIATION_ONLY', 'verified_received_amount' => 35000]);
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('production_tickets', 0);
    $this->assertDatabaseCount('refunds', 0);
    $this->postJson(route('pos.shifts.close'), ['shift_id' => $drawer->public_id, 'actual_cash_counted' => 135000])
        ->assertOk()->assertJsonPath('expected', 135000);
});
