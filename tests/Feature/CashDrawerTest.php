<?php

use App\Domains\Identity\ApprovalRequest;
use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Payment\Payment;
use App\Domains\Payment\Refund;
use App\Domains\Shift\CashDrawerShift;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('reconciles physical cash, preserves handover, and appends a manager-only correction', function () {
    ['order' => $sale, 'cashier' => $cashier, 'outlet' => $outlet, 'table' => $table] = $this->createPilotOrder();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $open = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 100_000])->assertCreated();
    $id = $open->json('public_id');
    $shift = CashDrawerShift::query()->sole();
    $this->postJson(route('pos.shifts.open'), ['opening_balance' => 100_000])->assertConflict()->assertJsonPath('code', 'DRAWER_ALREADY_OPEN');

    $cash = Payment::query()->create([
        'outlet_id' => $outlet->id, 'order_id' => $sale->id, 'cash_shift_id' => $shift->id, 'method' => 'CASH',
        'status' => 'CONFIRMED', 'amount_due' => 200_000, 'amount_tendered' => 250_000, 'change_amount' => 50_000, 'initiated_at' => now(),
    ]);
    $tab = Order::factory()->inOutlet($outlet, $table, 1)->create(['payment_flow' => 'PAY_LATER_POSTPAID', 'short_code' => 'TAB27']);
    $review = Order::factory()->inOutlet($outlet, $table, 1)->create(['short_code' => 'CHK23', 'payment_status' => 'NEEDS_REVIEW']);
    Payment::query()->create([
        'outlet_id' => $outlet->id, 'order_id' => $review->id, 'method' => 'EDC_DEBIT',
        'status' => 'NEEDS_REVIEW', 'amount_due' => 35_000, 'initiated_at' => now(),
    ]);
    $approval = fn () => ApprovalRequest::query()->create([
        'outlet_id' => $outlet->id, 'order_id' => $sale->id, 'request_type' => 'REFUND', 'requested_by' => $cashier->id,
        'reason' => 'Barang tidak tersedia', 'payload' => [],
    ]);
    $refund = ['outlet_id' => $outlet->id, 'order_id' => $sale->id, 'payment_id' => $cash->id, 'refund_method' => 'CASH', 'reason' => 'Bukti uji'];
    Refund::query()->create([...$refund, 'approval_request_id' => $approval()->id, 'cash_shift_id' => $shift->id, 'amount' => 20_000, 'status' => 'COMPLETED']);
    $pending = Refund::query()->create([...$refund, 'approval_request_id' => $approval()->id, 'amount' => 5_000, 'status' => 'APPROVED_PENDING_DISBURSEMENT']);

    $movement = ['shift_id' => $id, 'type' => 'CASH_IN', 'amount' => 10_000, 'reason' => 'Tambahan uang kecil'];
    $first = $this->postJson(route('pos.shifts.movements'), $movement, ['Idempotency-Key' => 'petty-cash-in'])->assertOk();
    $this->postJson(route('pos.shifts.movements'), $movement, ['Idempotency-Key' => 'petty-cash-in'])->assertOk()->assertJsonPath('id', $first->json('id'));
    $this->postJson(route('pos.shifts.movements'), [...$movement, 'amount' => 5_000], ['Idempotency-Key' => 'petty-cash-in'])->assertConflict();
    $this->postJson(route('pos.shifts.movements'), [...$movement, 'type' => 'CASH_OUT', 'amount' => 999_000], ['Idempotency-Key' => 'too-much'])->assertConflict();
    $this->postJson(route('pos.shifts.movements'), [...$movement, 'type' => 'CASH_OUT'], ['Idempotency-Key' => 'petty-cash-out'])->assertOk();

    $count = ['shift_id' => $id, 'actual_cash_counted' => 275_000];
    $this->postJson(route('pos.shifts.close'), $count)->assertUnprocessable()->assertJsonPath('code', 'DRAWER_VARIANCE_REASON_REQUIRED');
    $this->postJson(route('pos.shifts.close'), [...$count, 'reason' => 'Uang fisik kurang'])
        ->assertOk()->assertJsonPath('expected', 280_000)->assertJsonPath('variance', -5000);
    $this->postJson(route('pos.shifts.close'), [...$count, 'reason' => 'Uang fisik kurang'])->assertOk();
    $this->assertDatabaseCount('cash_movements', 2);
    $snapshot = $shift->refresh()->handover_snapshot;
    expect($snapshot['open_tabs'][0]['public_id'])->toBe($tab->public_id)
        ->and($snapshot['payment_reviews'][0]['public_id'])->toBe($review->public_id)
        ->and($snapshot['pending_refunds'][0]['public_id'])->toBe($pending->public_id)
        ->and($snapshot['balance']['expected'])->toBe(280_000);
    $adjust = ['shift_id' => $id, 'type' => 'POST_CLOSE_ADJUSTMENT', 'amount' => -5000, 'reason' => 'Koreksi pencatatan'];
    $this->postJson(route('pos.shifts.movements'), $adjust, ['Idempotency-Key' => 'close-adjust'])->assertForbidden();
    $this->actingAs($manager)->postJson(route('pos.shifts.movements'), $adjust, ['Idempotency-Key' => 'close-adjust'])->assertOk();
    expect($shift->refresh()->handover_snapshot)->toBe($snapshot);
    $this->assertDatabaseHas('cash_movements', ['cash_shift_id' => $shift->id, 'movement_type' => 'POST_CLOSE_ADJUSTMENT', 'amount' => -5000]);
    $this->assertDatabaseHas('audit_logs', ['actor_user_id' => $manager->id, 'action' => 'drawer.movement_recorded']);

    $this->actingAs($cashier)->postJson(route('pos.shifts.open'), ['opening_balance' => 50_000])->assertCreated();
    $this->get(route('pos.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('drawers.active.0.balance.expected', 50_000)
        ->where('drawers.closed.handover.open_tabs.0.short_code', 'TAB27')->etc());
});

it('blocks closing for uncertain cash and never exposes another outlet drawer', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $this->actingAs($cashier)->withSession(['token_version' => 0]);
    $shiftId = $this->postJson(route('pos.shifts.open'), ['opening_balance' => 0])->assertCreated()->json('public_id');
    $shift = CashDrawerShift::query()->sole();
    Payment::query()->create([
        'outlet_id' => $outlet->id, 'order_id' => $order->id, 'cash_shift_id' => $shift->id,
        'method' => 'CASH', 'status' => 'IN_PROGRESS', 'amount_due' => 35_000, 'initiated_at' => now(),
    ]);
    $count = ['shift_id' => $shiftId, 'actual_cash_counted' => 0];
    $this->postJson(route('pos.shifts.close'), $count)->assertConflict()->assertJsonPath('code', 'DRAWER_HAS_UNCERTAIN_CASH');
    $other = User::factory()->staff(Outlet::factory()->create())->create();
    $this->actingAs($other)->postJson(route('pos.shifts.close'), $count)->assertNotFound();
    expect($shift->refresh()->status)->toBe('OPEN');
});
