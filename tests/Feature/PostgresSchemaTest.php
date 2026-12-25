<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('keeps integer primary keys and generates unique ULIDs for public records', function () {
    ['order' => $order, 'cashier' => $cashier, 'outlet' => $outlet] = $this->createPilotOrder();

    foreach ([$order, $cashier, $outlet] as $model) {
        expect($model->getKey())->toBeInt()
            ->and(Str::isUlid($model->getRouteKey()))->toBeTrue();
    }

    expect([$order->getRouteKey(), $cashier->getRouteKey(), $outlet->getRouteKey()])->toHaveCount(3)
        ->and(array_unique([$order->getRouteKey(), $cashier->getRouteKey(), $outlet->getRouteKey()]))->toHaveCount(3);
});

it('rejects duplicates that violate pilot invariants', function (string $invariant) {
    ['order' => $order, 'cashier' => $cashier, 'outlet' => $outlet, 'table' => $table] = $this->createPilotOrder();
    $record = [
        'public_id' => (string) Str::ulid(),
        'outlet_id' => $outlet->getKey(),
    ];

    [$tableName, $row] = match ($invariant) {
        'active order' => ['orders', [
            ...$record,
            'table_id' => $table->getKey(),
            'short_code' => $order->getAttribute('short_code'),
            'payment_flow' => 'PAY_AT_OUTLET_PREPAID',
            'subtotal' => 35000,
            'service_charge' => 0,
            'tax_amount' => 0,
            'rounding_adjustment' => 0,
            'grand_total' => 35000,
            'pricing_config_version' => 1,
            'pricing_snapshot' => '{}',
            'placed_at' => now(),
        ]],
        'confirmed payment' => ['payments', [
            ...$record,
            'order_id' => $order->getKey(),
            'method' => 'EDC_DEBIT',
            'status' => 'CONFIRMED',
            'amount_due' => 35000,
            'initiated_at' => now(),
        ]],
        'primary ticket' => ['production_tickets', [
            ...$record,
            'order_id' => $order->getKey(),
            'table_id' => $table->getKey(),
            'ticket_type' => 'PRIMARY',
            'queued_at' => now(),
        ]],
        'open cash drawer' => ['cash_drawer_shifts', [
            ...$record,
            'opened_by_user_id' => $cashier->getKey(),
            'opening_balance' => 100000,
            'opened_at' => now(),
        ]],
        'unresolved QRIS attempt' => ['payments', [
            ...$record,
            'order_id' => $order->getKey(),
            'method' => 'QRIS_GATEWAY',
            'status' => 'NEEDS_REVIEW',
            'gateway_provider' => 'sandbox',
            'merchant_attempt_ref' => (string) Str::ulid(),
            'amount_due' => 35000,
            'initiated_at' => now(),
        ]],
    };

    if ($invariant !== 'active order') {
        DB::table($tableName)->insert($row);
    }

    $row['public_id'] = (string) Str::ulid();

    if ($invariant === 'unresolved QRIS attempt') {
        $row['merchant_attempt_ref'] = (string) Str::ulid();
    }

    expect(fn () => DB::transaction(fn () => DB::table($tableName)->insert($row)))
        ->toThrow(QueryException::class, '23505');

    expect(DB::table($tableName)->count())->toBe(1);
})->with(['active order', 'confirmed payment', 'primary ticket', 'open cash drawer', 'unresolved QRIS attempt']);

it('rejects self approval and preserves the previous state on rollback', function () {
    ['order' => $order, 'cashier' => $cashier, 'outlet' => $outlet] = $this->createPilotOrder();

    expect(fn () => DB::transaction(function () use ($order, $cashier, $outlet): void {
        $order->update(['payment_status' => 'NEEDS_REVIEW']);

        DB::table('approval_requests')->insert([
            'public_id' => (string) Str::ulid(),
            'outlet_id' => $outlet->getKey(),
            'order_id' => $order->getKey(),
            'request_type' => 'REFUND',
            'requested_by' => $cashier->getKey(),
            'decided_by' => $cashier->getKey(),
            'decided_at' => now(),
            'reason' => 'Incorrect item',
            'payload' => '{}',
            'status' => 'APPROVED',
        ]);
    }))->toThrow(QueryException::class, 'approval_requests_no_self_decision');

    expect($order->refresh()->getAttribute('payment_status'))->toBe('UNPAID')
        ->and(DB::table('approval_requests')->count())->toBe(0);
});

it('cannot assign an order to a table owned by a different outlet', function () {
    ['order' => $order] = $this->createPilotOrder();
    ['table' => $otherTable] = $this->createPilotOrder();

    expect(fn () => DB::transaction(fn () => $order->update(['table_id' => $otherTable->getKey()])))
        ->toThrow(QueryException::class, 'orders_table_outlet_fk');
});
