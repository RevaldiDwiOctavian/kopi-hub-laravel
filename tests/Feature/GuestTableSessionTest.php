<?php

use App\Domains\Ordering\GuestSession;
use App\Domains\Ordering\GuestTableSessions;
use App\Domains\Outlet\Outlet;
use App\Models\User;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Inertia\Testing\AssertableInertia;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('starts a scoped visit on scan, reuses it on rescan and serves the table without the QR token', function () {
    ['table' => $table, 'order' => $order] = $this->createPilotOrder();
    $qr = bin2hex(random_bytes(32));
    $table->update(['qr_token' => $qr]);

    $response = $this->get(route('tables.scan', $qr))->assertRedirect(route('guest.menu'));
    expect($response->getCookie(config('session.cookie'))?->isHttpOnly())->toBeTrue();
    $this->get(route('tables.scan', $qr))->assertRedirect(route('guest.menu'));

    $visit = GuestSession::query()->sole();
    $order->update(['guest_session_id' => $visit->getKey()]);
    $otherBrowser = new Store('other-browser', new ArraySessionHandler(120));
    expect(app(GuestTableSessions::class)->ownsOrder(session()->driver(), $order))->toBeTrue()
        ->and(app(GuestTableSessions::class)->ownsOrder($otherBrowser, $order))->toBeFalse();

    $this->get(route('guest.menu'))->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('TableLanding')
        ->where('tableNumber', '07')
        ->where('sessionActive', true)
        ->missing('qrToken')
        ->etc());
});

it('ends idle ordering rights while preserving ownership across the next scan', function () {
    ['table' => $table, 'order' => $order] = $this->createPilotOrder();
    $qr = bin2hex(random_bytes(32));
    $table->update(['qr_token' => $qr]);
    config(['session.guest_table_idle_minutes' => 60]);
    $this->get(route('tables.scan', $qr))->assertRedirect();
    $visit = GuestSession::query()->sole();
    $order->update(['guest_session_id' => $visit->getKey()]);

    $this->travel(40)->minutes();
    $this->get(route('guest.menu'))->assertOk();
    $this->travel(21)->minutes();
    $this->artisan('guest-sessions:expire')->assertSuccessful();
    expect($visit->refresh()->status)->toBe('ACTIVE');

    $this->travel(40)->minutes();
    $this->artisan('guest-sessions:expire')->assertSuccessful();
    expect($visit->refresh()->status)->toBe('ENDED');
    $this->assertDatabaseHas('guest_sessions', ['id' => $visit->getKey(), 'end_reason' => 'TTL_EXPIRED']);
    $this->get(route('guest.menu'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sessionActive', false)->etc());

    $this->get(route('tables.scan', $qr))->assertRedirect();
    $this->assertDatabaseCount('guest_sessions', 2);
    expect(app(GuestTableSessions::class)->ownsOrder(session()->driver(), $order))->toBeTrue();
});

it('does not extend idle visits when a live screen refreshes itself', function () {
    ['table' => $table] = $this->createPilotOrder();
    $qr = bin2hex(random_bytes(32));
    $table->update(['qr_token' => $qr]);
    config(['session.guest_table_idle_minutes' => 60]);
    $this->get(route('tables.scan', $qr))->assertRedirect();
    $original = GuestSession::query()->sole();

    $this->travel(50)->minutes();
    $this->get(route('guest.menu'), ['X-KopiHub-Refresh' => '1'])->assertOk();
    expect($original->fresh()->expires_at->equalTo($original->expires_at))->toBeTrue();
    $this->travel(11)->minutes();
    $this->get(route('guest.menu'), ['X-KopiHub-Refresh' => '1'])->assertInertia(fn (AssertableInertia $page) => $page
        ->where('sessionActive', false)->etc());
});

it('lets the assigned outlet cashier clear visits while preserving open orders and audit history', function () {
    ['outlet' => $outlet, 'cashier' => $cashier, 'table' => $table, 'order' => $order] = $this->createPilotOrder();
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $otherCashier = User::factory()->staff(Outlet::factory()->create(), 'CASHIER')->create();
    $qr = bin2hex(random_bytes(32));
    $table->update(['qr_token' => $qr]);
    $this->get(route('tables.scan', $qr))->assertRedirect();
    $visit = GuestSession::query()->sole();
    $order->update(['guest_session_id' => $visit->getKey()]);
    $route = route('pos.tables.clear-session', $table);

    $this->actingAs($barista)->withSession(['token_version' => 0])->postJson($route)->assertForbidden();
    $this->actingAs($otherCashier)->withSession(['token_version' => 0])->postJson($route)->assertNotFound();
    $this->actingAs($cashier)->withSession(['token_version' => 0])->post($route)->assertRedirect();

    $this->assertDatabaseHas('guest_sessions', [
        'id' => $visit->getKey(),
        'status' => 'ENDED',
        'end_reason' => 'STAFF_CLEARED_TABLE',
        'ended_by_user_id' => $cashier->id,
    ]);
    $this->assertDatabaseHas('orders', ['id' => $order->getKey(), 'guest_session_id' => $visit->getKey(), 'order_status' => 'OPEN']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'table.sessions_cleared', 'actor_user_id' => $cashier->id]);
    expect(app(GuestTableSessions::class)->ownsOrder(session()->driver(), $order))->toBeTrue();
});
