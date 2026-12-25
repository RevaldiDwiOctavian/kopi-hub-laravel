<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Kitchen\QueuePrimaryTicket;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use App\Models\User;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('claims a ticket once, audits a barista takeover and blocks ready with a problem', function () {
    ['outlet' => $outlet, 'order' => $order] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID']);
    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $product = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 35_000]);
    $order->items()->create([
        'product_id' => $product->id, 'product_name_snapshot' => 'Latte', 'unit_base_price' => 35_000,
        'modifiers_total_per_unit' => 0, 'line_total' => 35_000, 'quantity' => 1, 'modifiers_snapshot' => [],
    ]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $replacement = User::factory()->staff($outlet, 'BARISTA')->create();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $cashier = User::factory()->staff($outlet, 'CASHIER')->create();
    $kitchen = fn (string $action) => route('kds.tickets.action', ['ticket' => $ticket, 'action' => $action]);

    $this->actingAs($barista)->withSession(['token_version' => 0]);
    $this->get(route('kds.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('ProductionBoard')->where('tickets.0.shortCode', $order->short_code)->where('tickets.0.production', 'QUEUED')->etc());
    $this->postJson($kitchen('claim'), ['revision' => 1])->assertNoContent();
    $this->actingAs($replacement)->postJson($kitchen('claim'), ['revision' => 1])->assertConflict()->assertJsonPath('code', 'TICKET_CHANGED');
    $this->actingAs($replacement)->postJson($kitchen('takeover'), [
        'revision' => 2, 'staff_id' => $replacement->public_id, 'reason' => 'Tablet lama hilang',
    ])->assertForbidden();

    $this->actingAs($manager)->postJson($kitchen('takeover'), [
        'revision' => 2, 'staff_id' => $replacement->public_id, 'reason' => 'Tablet lama hilang',
    ])->assertNoContent();
    expect($ticket->refresh()->claimed_by_barista_id)->toBe($replacement->id)
        ->and($ticket->events()->latest('id')->firstOrFail()->metadata)->toMatchArray(['from' => $barista->id, 'to' => $replacement->id, 'mode' => 'TAKEOVER']);
    $this->actingAs($barista)->postJson($kitchen('ready'), ['revision' => 3])->assertForbidden();

    $barista->increment('token_version');
    $this->actingAs($barista->refresh())->postJson($kitchen('ready'), ['revision' => 3])->assertUnauthorized();
    $this->actingAs($replacement)->withSession(['token_version' => 0]);
    $issueUrl = route('kds.tickets.flag-issue', ['ticket' => $ticket, 'ticketItem' => $ticket->items()->sole()->id]);
    $this->postJson($issueUrl, ['revision' => 3])->assertUnprocessable()->assertJsonValidationErrors('reason');
    $this->postJson($issueUrl, ['revision' => 3, 'reason' => 'Susu habis'])->assertNoContent();
    $this->postJson($kitchen('ready'), ['revision' => 4])->assertConflict()->assertJsonPath('code', 'TICKET_HAS_UNRESOLVED_ISSUE');
    $this->actingAs($cashier)->get(route('pos.production'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('tickets.0.hasIssue', true)->where('tickets.0.items.0.issue', 'Susu habis')->etc());

    $stranger = User::factory()->staff(Outlet::factory()->create(), 'BARISTA')->create();
    $this->actingAs($stranger)->postJson($kitchen('ready'), ['revision' => 4])->assertNotFound();
});

it('moves one order, checks destination versions, records handoff and leaves delivered postpaid orders open', function () {
    ['outlet' => $outlet, 'order' => $order, 'table' => $origin] = $this->createPilotOrder();
    $order->update(['payment_flow' => 'PAY_LATER_POSTPAID']);
    $table = Table::query()->create(['outlet_id' => $outlet->id, 'table_number' => '09', 'qr_token' => bin2hex(random_bytes(32))]);
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $runner = User::factory()->staff($outlet, 'CASHIER')->create(['can_deliver' => true]);
    $replacement = User::factory()->staff($outlet, 'BARISTA')->create(['can_deliver' => true]);
    $third = User::factory()->staff($outlet, 'CASHIER')->create(['can_deliver' => true]);
    $ticket = app(QueuePrimaryTicket::class)->queue($order);
    $kitchen = fn (string $action) => route('kds.tickets.action', ['ticket' => $ticket, 'action' => $action]);
    $delivery = fn (string $action) => route('delivery.tickets.action', ['ticket' => $ticket, 'action' => $action]);

    $this->actingAs($barista)->withSession(['token_version' => 0]);
    $this->postJson($kitchen('claim'), ['revision' => 1])->assertNoContent();
    $this->postJson($kitchen('ready'), ['revision' => 2])->assertNoContent();
    $this->postJson($delivery('claim'), ['revision' => 3])->assertForbidden();
    $this->actingAs($runner)->postJson($delivery('claim'), ['revision' => 3])->assertNoContent();
    $this->actingAs($replacement)->postJson($delivery('claim'), ['revision' => 3])->assertConflict();
    $this->actingAs($runner)->postJson($delivery('handoff'), [
        'revision' => 4, 'staff_id' => $replacement->public_id, 'reason' => 'Serah terima nampan',
    ])->assertNoContent();
    $this->actingAs($runner)->postJson($delivery('deliver'), ['revision' => 5])->assertForbidden();
    $this->actingAs($manager)->postJson($delivery('takeover'), [
        'revision' => 5, 'staff_id' => $third->public_id, 'reason' => 'Perangkat pengantar dicabut',
    ])->assertNoContent();
    $this->actingAs($replacement)->postJson($delivery('deliver'), ['revision' => 6])->assertForbidden();
    $this->actingAs($third)->postJson($delivery('return-ready'), ['revision' => 6])->assertUnprocessable();
    $this->postJson($delivery('return-ready'), ['revision' => 6, 'reason' => 'Pelanggan belum ada di meja'])->assertNoContent();
    $this->postJson($delivery('claim'), ['revision' => 7])->assertNoContent();
    $this->actingAs($manager)->postJson(route('pos.production.move', ['ticket' => $ticket]), [
        'revision' => 8, 'table_id' => $table->public_id, 'reason' => 'Pelanggan pindah meja',
    ])->assertNoContent();
    $this->actingAs($third)->postJson($delivery('deliver'), ['revision' => 8])->assertConflict()->assertJsonPath('code', 'TICKET_CHANGED');
    $this->postJson($delivery('deliver'), ['revision' => 9])->assertNoContent();
    expect($order->refresh()->table_id)->toBe($table->id)
        ->and($order->order_status)->toBe('OPEN')
        ->and($order->payment_status)->toBe('UNPAID')
        ->and($ticket->refresh()->delivery_status)->toBe('DELIVERED');
    $this->assertDatabaseHas('tables', ['id' => $origin->id, 'table_number' => '07']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'ticket.table_moved', 'subject_id' => $ticket->id]);
});
