<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Kitchen\TicketWorkflow;
use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\OrderRecovery;
use App\Domains\Ordering\OutletPaymentDeadlines;
use App\Domains\Payment\PosPayments;
use App\Domains\Payment\QrisSimulation;
use App\Domains\Payment\ReconcileSimulatedQris;
use App\Domains\Shift\DrawerOperations;
use App\Models\User;
use App\Support\BusinessConflict;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('serializes simultaneous simulated QRIS requests onto one attempt', function () {
    ['order' => $order] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'QRIS_PREPAID', 'payment_expires_at' => null]);
    $simulation = app(QrisSimulation::class);
    $original = DB::getDefaultConnection();
    $first = DB::connection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $first->beginTransaction();
        $attempt = $simulation->start($order);
        DB::setDefaultConnection('contender');
        expect(fn () => $simulation->start($order))->toThrow(QueryException::class, '55P03');
        $first->commit();

        $retry = $simulation->start($order);
        expect($retry->public_id)->toBe($attempt->public_id)
            ->and($retry->merchant_attempt_ref)->toBe($attempt->merchant_attempt_ref)
            ->and($second->table('payments')->where('order_id', $order->id)->count())->toBe(1);
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});

it('reuses one QRIS settlement when two PostgreSQL connections process the paid status', function () {
    ['order' => $order] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'QRIS_PREPAID', 'payment_expires_at' => null]);
    $simulation = app(QrisSimulation::class);
    $simulation->start($order);
    $attempt = $simulation->simulatePaid($order);
    $reconciler = app(ReconcileSimulatedQris::class);
    $original = DB::getDefaultConnection();
    $first = DB::connection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $first->beginTransaction();
        $settled = $reconciler->handle($attempt);
        $receipt = $settled->receipt()->sole()->public_id;
        DB::setDefaultConnection('contender');
        expect(fn () => $reconciler->handle($attempt))->toThrow(QueryException::class, '55P03');
        $first->commit();

        $retry = $reconciler->handle($attempt);
        expect($retry->receipt()->sole()->public_id)->toBe($receipt);
        expect($second->table('payment_webhook_events')->count())->toBe(1);
        expect($second->table('payments')->where('order_id', $order->id)->where('status', 'CONFIRMED')->count())->toBe(1);
        expect($second->table('receipts')->where('order_id', $order->id)->count())->toBe(1);
        expect($second->table('production_tickets')->where('order_id', $order->id)->count())->toBe(1);
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});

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

it('serializes claims against the order and rejects a second claimant after commit', function (string $lane, string $assignee) {
    ['order' => $order, 'outlet' => $outlet] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID']);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $firstActor = User::factory()->staff($outlet, 'BARISTA')->create(['can_deliver' => true]);
    $secondActor = User::factory()->staff($outlet, 'BARISTA')->create(['can_deliver' => true]);
    $workflow = app(TicketWorkflow::class);

    if ($lane === 'delivery') {
        $workflow->kitchen($ticket, $firstActor, 'claim', ['revision' => 1]);
        $workflow->kitchen($ticket, $firstActor, 'ready', ['revision' => 2]);
    }

    $revision = (int) $ticket->refresh()->revision;
    $first = DB::connection();
    $original = DB::getDefaultConnection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $first->beginTransaction();
        $workflow->{$lane}($ticket, $firstActor, 'claim', ['revision' => $revision]);

        DB::setDefaultConnection('contender');
        expect($first->getPdo())->not->toBe($second->getPdo());
        expect(fn () => $workflow->{$lane}($ticket, $secondActor, 'claim', ['revision' => $revision]))
            ->toThrow(QueryException::class, '55P03');

        $first->commit();
        expect(fn () => $workflow->{$lane}($ticket, $secondActor, 'claim', ['revision' => $revision]))
            ->toThrow(BusinessConflict::class, 'Tiket sudah berubah.');
        expect($second->table('production_tickets')->where('id', $ticket->id)->value($assignee))->toBe($firstActor->id);
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
})->with([
    ['kitchen', 'claimed_by_barista_id'],
    ['delivery', 'assigned_runner_id'],
]);

it('makes close wait on the cash drawer lock before inspecting an uncertain receipt or refund', function (string $transfer) {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $drawers = app(DrawerOperations::class);
    $shift = $drawers->open($outlet, $cashier, 'MAIN', 100_000);
    $first = DB::connection();
    $original = DB::getDefaultConnection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $first->beginTransaction();
        $drawers->lock($outlet, $shift->public_id);
        $paymentId = $first->table('payments')->insertGetId([
            'public_id' => (string) Str::ulid(), 'order_id' => $order->id, 'outlet_id' => $outlet->id,
            'cash_shift_id' => $shift->id, 'amount_due' => 35_000, 'method' => 'CASH',
            'status' => $transfer === 'payment' ? 'IN_PROGRESS' : 'CONFIRMED', 'initiated_at' => now(),
        ]);

        if ($transfer === 'refund') {
            $approvalId = $first->table('approval_requests')->insertGetId([
                'public_id' => (string) Str::ulid(), 'order_id' => $order->id, 'outlet_id' => $outlet->id,
                'requested_by' => $cashier->id, 'request_type' => 'REFUND', 'reason' => 'Uji konkurensi', 'payload' => '{}',
            ]);
            $first->table('refunds')->insert([
                'public_id' => (string) Str::ulid(), 'order_id' => $order->id, 'outlet_id' => $outlet->id,
                'payment_id' => $paymentId, 'approval_request_id' => $approvalId, 'cash_shift_id' => $shift->id,
                'refund_method' => 'CASH', 'amount' => 5000, 'reason' => 'Uji konkurensi', 'status' => 'DISBURSEMENT_NEEDS_REVIEW',
            ]);
        }

        DB::setDefaultConnection('contender');
        expect($first->getPdo())->not->toBe($second->getPdo());
        expect(fn () => $drawers->close($outlet, $cashier, $shift->public_id, 100_000, null))->toThrow(QueryException::class, '55P03');
        $first->commit();
        expect(fn () => $drawers->close($outlet, $cashier, $shift->public_id, 100_000, null))
            ->toThrow(BusinessConflict::class, 'Cocokkan hasil penerimaan atau pencairan tunai sebelum menutup laci.');
        expect($second->table('cash_drawer_shifts')->where('id', $shift->id)->value('status'))->toBe('OPEN');
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
})->with(['payment', 'refund']);

it('serializes two POS sessions during start and confirmation of the same cash payment', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $drawer = app(DrawerOperations::class)->open($outlet, $cashier, 'MAIN', 100_000);
    $payments = app(PosPayments::class);
    $original = DB::getDefaultConnection();
    $first = DB::connection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");
    $beginFromOtherTerminal = fn () => $payments->start($outlet, $order, $cashier, 'terminal-b', 'start-b', 'CASH', $drawer->public_id);

    try {
        $first->beginTransaction();
        $started = $payments->start($outlet, $order, $cashier, 'terminal-a', 'start-a', 'CASH', $drawer->public_id);
        $attempt = $started['attempt_public_id'];
        expect($started['can_collect'])->toBeTrue();

        DB::setDefaultConnection('contender');
        expect($first->getPdo())->not->toBe($second->getPdo());
        expect($beginFromOtherTerminal)->toThrow(QueryException::class, '55P03');
        $first->commit();
        expect($beginFromOtherTerminal())->toMatchArray(['attempt_public_id' => $attempt, 'can_collect' => false]);

        DB::setDefaultConnection($original);
        $first->beginTransaction();
        $done = $payments->confirm($outlet, $order, $cashier, 'terminal-a', $attempt, 'CASH', 50_000, null);

        DB::setDefaultConnection('contender');
        $confirmFromOtherTerminal = fn () => $payments->confirm($outlet, $order, $cashier, 'terminal-b', $attempt, 'CASH', 50_000, null);
        expect($confirmFromOtherTerminal)->toThrow(QueryException::class, '55P03');
        $first->commit();
        expect($confirmFromOtherTerminal())->toMatchArray(['status' => 'CONFIRMED', 'receipt_public_id' => $done['receipt_public_id']]);
        expect($second->table('payments')->where('order_id', $order->id)->count())->toBe(1)
            ->and($second->table('receipts')->where('order_id', $order->id)->count())->toBe(1)
            ->and($second->table('production_tickets')->where('order_id', $order->id)->count())->toBe(1);
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});

it('rechecks an extended deadline after waiting for a competing order lock', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $deadlines = app(OutletPaymentDeadlines::class);
    $cutoff = $order->payment_expires_at;
    $first = DB::connection();
    $original = DB::getDefaultConnection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $this->travelTo($cutoff->subSecond());
        $first->beginTransaction();
        $extension = $deadlines->extend($outlet, $cashier, 30, 15, 'Antrean panjang', 'queue-extension');
        expect($extension['updated_orders'])->toBe(1);

        $this->travelTo($cutoff);
        DB::setDefaultConnection('contender');
        expect(fn () => $deadlines->sweep())->toThrow(QueryException::class, '55P03');
        $first->commit();
        expect($deadlines->sweep()['expired'])->toBe(0)
            ->and($second->table('orders')->where('id', $order->id)->value('order_status'))->toBe('OPEN');
        expect($second->table('orders')->where('id', $order->id)->value('payment_expires_at'))->not->toBeNull();
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});

it('makes a cashier and guest racing to reorder share one replacement', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier, 'table' => $table] = $this->createPilotOrder();
    $outlet->update(['is_service_open' => true]);
    $visit = GuestSession::query()->create([
        'outlet_id' => $outlet->id, 'table_id' => $table->id, 'qr_version_at_scan' => 1,
        'session_token_hash' => hash('sha256', 'guest-race'), 'last_active_at' => now(), 'expires_at' => now()->addHour(),
    ]);
    $order->update(['guest_session_id' => $visit->id, 'order_status' => 'EXPIRED', 'closed_at' => now()]);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Coffee']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 35000]);
    $cart = [['product_id' => $product->public_id, 'quantity' => 1, 'notes' => null, 'modifier_option_ids' => []]];
    $recovery = app(OrderRecovery::class);
    $posQuote = $recovery->recover($order, $cart, null, $cashier)['quote']['quote_token'];
    $guestQuote = $recovery->recover($order, $cart, $visit, null)['quote']['quote_token'];
    $original = DB::getDefaultConnection();
    $first = DB::connection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $first->beginTransaction();
        $result = $recovery->recover($order, $cart, null, $cashier, $posQuote, 'cashier-confirmation');
        DB::setDefaultConnection('contender');
        $guestReorder = fn () => $recovery->recover($order, $cart, $visit, null, $guestQuote, 'different-guest-key');
        expect($guestReorder)->toThrow(QueryException::class, '55P03');
        $first->commit();
        expect($guestReorder()['replacement_id'])->toBe($result['replacement_id']);
        expect($second->table('orders')->where('replaced_from_order_id', $order->id)->count())->toBe(1);
        expect($second->table('orders')->where('id', $order->id)->value('order_status'))->toBe('EXPIRED');
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});

it('does not allow guest cancellation to overtake the start of payment', function () {
    ['order' => $order, 'outlet' => $outlet, 'cashier' => $cashier, 'table' => $table] = $this->createPilotOrder();
    $visit = GuestSession::query()->create([
        'outlet_id' => $outlet->id, 'table_id' => $table->id, 'qr_version_at_scan' => 1,
        'session_token_hash' => hash('sha256', 'cancel-race'), 'last_active_at' => now(), 'expires_at' => now()->addHour(),
    ]);
    $order->update(['guest_session_id' => $visit->id]);
    $original = DB::getDefaultConnection();
    $first = DB::connection();
    config(['database.connections.contender' => $first->getConfig()]);
    $second = DB::connection('contender');
    $second->statement("SET lock_timeout TO '250ms'");

    try {
        $first->beginTransaction();
        app(PosPayments::class)->start($outlet, $order, $cashier, 'cashier-terminal', 'start-once', 'EDC_DEBIT', null);
        DB::setDefaultConnection('contender');
        $cancel = fn () => app(OrderRecovery::class)->cancel($order);
        expect($cancel)->toThrow(QueryException::class, '55P03');
        $first->commit();
        expect($cancel)->toThrow(BusinessConflict::class, 'Pesanan ini tidak dapat dibatalkan sendiri.');
        expect($second->table('orders')->where('id', $order->id)->value('order_status'))->toBe('OPEN');
    } finally {
        DB::setDefaultConnection($original);

        if ($first->transactionLevel() > 0) {
            $first->rollBack();
        }

        DB::purge('contender');
    }
});
