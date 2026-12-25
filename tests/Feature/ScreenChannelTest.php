<?php

use App\Domains\Ordering\GuestSession;
use App\Domains\Outlet\Outlet;
use App\Models\User;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

beforeEach(function (): void {
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.app_id' => 'channel-test',
        'broadcasting.connections.reverb.key' => 'channel-test-key',
        'broadcasting.connections.reverb.secret' => 'channel-test-fixture-secret',
    ]);

    require base_path('routes/channels.php');
});

it('authorizes staff only for its current roles and outlet', function () {
    $outlet = Outlet::factory()->create();
    $otherOutlet = Outlet::factory()->create();
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $socket = ['socket_id' => '234.567'];

    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$outlet->id.kds"])->assertForbidden();
    $this->actingAs($barista)->withSession(['token_version' => 0]);
    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$outlet->id.kds"])
        ->assertOk()->assertJsonStructure(['auth']);
    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$otherOutlet->id.kds"])->assertForbidden();
    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$outlet->id.pos"])->assertForbidden();
    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$outlet->id.delivery"])->assertForbidden();

    $barista->increment('token_version');
    $this->actingAs($barista->refresh());
    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$outlet->id.kds"])->assertForbidden();
    $this->actingAs($manager);
    $this->postJson(route('screens.authorize'), [...$socket, 'channel_name' => "private-outlet.$outlet->id.manager"])->assertOk();
});

it('authorizes an order subscription only with the original browser credential even after the visit ends', function () {
    ['order' => $order, 'table' => $table] = $this->createPilotOrder();
    $qr = bin2hex(random_bytes(32));
    $table->update(['qr_token' => $qr]);
    $this->get(route('tables.scan', $qr))->assertRedirect();
    $visit = GuestSession::query()->sole();
    $order->update(['guest_session_id' => $visit->id]);
    $visit->update(['status' => 'ENDED', 'ended_at' => now(), 'end_reason' => 'STAFF_CLEARED_TABLE']);

    $payload = ['socket_id' => '234.567', 'channel_name' => 'private-guest-order.'.$order->public_id];
    $this->postJson(route('screens.authorize'), $payload)->assertOk()->assertJsonStructure(['auth']);
    $this->flushSession();
    $this->postJson(route('screens.authorize'), $payload)->assertForbidden();
    $this->postJson(route('screens.authorize'), [...$payload, 'socket_id' => 'invalid'])->assertUnprocessable();
});
