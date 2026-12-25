<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('serializes overlapping confirmed payments on independent PostgreSQL connections', function () {
    ['order' => $order, 'outlet' => $outlet] = $this->createPilotOrder();

    $first = DB::connection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $payment = [
        'outlet_id' => $outlet->getKey(),
        'order_id' => $order->getKey(),
        'method' => 'EDC_DEBIT',
        'status' => 'CONFIRMED',
        'amount_due' => 35000,
        'initiated_at' => now(),
    ];

    try {
        $first->beginTransaction();
        $first->table('payments')->insert([...$payment, 'public_id' => (string) Str::ulid()]);

        $second->statement("SET lock_timeout TO '250ms'");
        expect($first->getPdo())->not->toBe($second->getPdo());
        expect(fn () => $second->table('payments')->insert([...$payment, 'public_id' => (string) Str::ulid()]))
            ->toThrow(QueryException::class, '55P03');

        $first->commit();
        expect(fn () => $second->table('payments')->insert([...$payment, 'public_id' => (string) Str::ulid()]))
            ->toThrow(QueryException::class, '23505');

        expect($second->table('payments')->where('order_id', $order->getKey())->count())->toBe(1);
    } finally {
        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});
