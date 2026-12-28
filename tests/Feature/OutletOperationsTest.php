<?php

use App\Domains\Catalog\ItemAvailabilityChecker;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\ModifierOption;
use App\Domains\Catalog\Product;
use App\Domains\Identity\ApprovalRequest;
use App\Domains\Ordering\PriceBreakdown;
use App\Domains\Outlet\AcceptNewOrders;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use App\Models\User;
use App\Support\Money;
use App\Support\Rounding;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\CreatesPilotOrders;

uses(CreatesPilotOrders::class);

it('logs in active staff, hides credentials in page props and rejects revoked sessions', function () {
    ['cashier' => $cashier, 'outlet' => $outlet] = $this->createPilotOrder();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();

    $this->post(route('staff.login'), ['email' => $cashier->email, 'password' => 'password'])
        ->assertRedirect(route('staff.workspace'))
        ->assertSessionHas('token_version', 0);

    $this->get(route('staff.workspace'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('OutletWorkspace')->where('canOperatePos', true)
        ->where('auth.user.public_id', $cashier->public_id)->missing('auth.user.password')->missing('auth.user.token_version')
        ->etc());

    $this->actingAs($manager)->withSession(['token_version' => $manager->token_version])
        ->post(route('manager.staff.revoke', $cashier), ['reason' => 'Tablet hilang'])->assertRedirect();

    $this->assertDatabaseHas('users', ['id' => $cashier->id, 'token_version' => 1]);
    $this->assertDatabaseHas('audit_logs', ['action' => 'staff.sessions_revoked', 'reason' => 'Tablet hilang']);

    $this->actingAs($cashier->refresh())->withSession(['token_version' => 0])
        ->getJson(route('staff.workspace'))->assertUnauthorized();
});

it('provisions a scoped staff account and rejects changes across outlets or from a cashier', function () {
    ['outlet' => $outlet, 'cashier' => $cashier] = $this->createPilotOrder();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $foreign = User::factory()->staff(Outlet::factory()->create())->create();
    $payload = [
        'name' => 'Barista Sore', 'email' => 'barista-m1@example.test', 'password' => 'long-password-42',
        'role' => 'BARISTA', 'can_deliver' => true, 'is_active' => true,
    ];

    $this->actingAs($cashier)->withSession(['token_version' => 0])
        ->postJson(route('manager.staff.store'), $payload)->assertForbidden();

    $this->actingAs($manager)->withSession(['token_version' => 0])
        ->post(route('manager.staff.store'), $payload)->assertRedirect();
    $staff = User::query()->where('email', $payload['email'])->firstOrFail();
    expect($staff->outlet_id)->toBe($outlet->getKey())->and($staff->can_deliver)->toBeTrue();
    expect($staff->password)->not->toBe($payload['password']);

    $this->patchJson(route('manager.staff.update', $foreign), $payload)->assertNotFound();
    $this->patch(route('manager.staff.update', $staff), [...$payload, 'is_active' => false])->assertRedirect();
    $this->assertDatabaseHas('users', ['id' => $staff->id, 'token_version' => 1, 'is_active' => false]);
});

it('records a remote decision once and keeps audit logs append-only', function () {
    ['order' => $order, 'outlet' => $outlet] = $this->createPilotOrder();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $otherManager = User::factory()->staff($outlet, 'MANAGER')->create();
    $payload = ['order_public_id' => $order->getRouteKey(), 'request_type' => 'TICKET_CORRECTION', 'reason' => 'Item salah'];

    $this->actingAs($manager)->withSession(['token_version' => 0]);
    $this->post(route('pos.approvals'), $payload, ['Idempotency-Key' => 'approval-test'])->assertRedirect();
    $this->post(route('pos.approvals'), $payload, ['Idempotency-Key' => 'approval-test'])->assertRedirect();
    $approval = ApprovalRequest::query()->sole();

    $this->postJson(route('manager.approvals.approve', $approval))->assertForbidden()
        ->assertJsonPath('message', 'SELF_APPROVAL_FORBIDDEN');
    $this->actingAs($otherManager)->withSession(['token_version' => 0]);
    $this->post(route('manager.approvals.approve', $approval))->assertRedirect();
    $this->post(route('manager.approvals.approve', $approval))->assertRedirect();

    $this->assertDatabaseHas('approval_requests', ['id' => $approval->getKey(), 'status' => 'APPROVED', 'decided_by' => $otherManager->id]);
    expect(DB::table('audit_logs')->where('action', 'approval.decided')->count())->toBe(1);
    $this->get(route('manager.audit.index'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('initialPanel', 'audit')->where('audit.0.actor_name', $otherManager->name)->etc());
    expect(fn () => DB::transaction(fn () => DB::table('audit_logs')->update(['action' => 'tampered'])))
        ->toThrow(QueryException::class, 'Audit logs are append-only');
    $this->assertDatabaseCount('refunds', 0);
});

it('appends a pricing version only when pricing changes', function () {
    ['outlet' => $outlet] = $this->createPilotOrder();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $this->actingAs($manager)->withSession(['token_version' => 0]);

    $payload = [
        'name' => 'KopiHub Pilot', 'timezone' => 'Asia/Jakarta', 'tax_rate_bps' => 1000,
        'service_charge_bps' => 500, 'rounding_mode' => 'NEAREST_100',
        'pay_later_enabled' => true, 'pay_later_max_amount' => 150000, 'pay_later_max_active_per_session' => 3,
    ];
    $this->put(route('manager.settings.update'), $payload)->assertRedirect();
    $this->put(route('manager.settings.update'), [...$payload, 'name' => 'KopiHub Baru'])->assertRedirect();

    $this->assertDatabaseHas('outlets', ['id' => $outlet->getKey(), 'pricing_config_version' => 2]);
    $this->assertDatabaseHas('outlet_pricing_versions', ['outlet_id' => $outlet->getKey(), 'version' => 1, 'tax_rate_bps' => 0]);
    $this->assertDatabaseHas('outlet_pricing_versions', ['outlet_id' => $outlet->getKey(), 'version' => 2, 'tax_rate_bps' => 1000]);
    $this->assertDatabaseCount('outlet_pricing_versions', 2);
});

it('prints local QR and rejects the old token after rotation', function () {
    $outlet = Outlet::factory()->create();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $this->actingAs($manager)->withSession(['token_version' => 0]);
    $this->post(route('manager.tables.store'), ['table_number' => '07', 'is_active' => true])->assertRedirect();
    $table = Table::query()->sole();
    $oldToken = $table->getAttribute('qr_token');
    DB::table('guest_sessions')->insert([
        'outlet_id' => $outlet->getKey(),
        'table_id' => $table->getKey(),
        'session_token_hash' => hash('sha256', 'm1-session-fixture'),
        'qr_version_at_scan' => 1,
        'last_active_at' => now(),
        'expires_at' => now()->addMinutes(5),
    ]);

    $this->get(route('manager.tables.printable', $table))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('TableQr')->where('tableNumber', '07')
        ->where('qrImage', fn (string $value) => str_starts_with($value, 'data:image/svg+xml;base64,'))
        ->etc());
    $this->get(route('tables.scan', $oldToken))->assertRedirect(route('guest.menu'));
    $this->post(route('manager.tables.rotate', $table))->assertRedirect();
    $this->get(route('tables.scan', $oldToken))->assertNotFound();
    $this->get(route('tables.scan', $table->refresh()->getAttribute('qr_token')))
        ->assertRedirect(route('guest.menu'));
    $this->assertDatabaseHas('audit_logs', ['action' => 'table.qr_rotated']);
    $this->assertDatabaseHas('guest_sessions', ['table_id' => $table->getKey(), 'status' => 'ENDED', 'end_reason' => 'QR_ROTATED']);
});

it('does not close existing orders when a cashier pauses new requests', function () {
    ['cashier' => $cashier, 'outlet' => $outlet, 'order' => $order] = $this->createPilotOrder();
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();

    $this->actingAs($barista)->withSession(['token_version' => 0])
        ->postJson(route('pos.service-status'), ['is_service_open' => true, 'reason' => 'Buka'])->assertForbidden();
    $this->actingAs($cashier)->withSession(['token_version' => 0])
        ->post(route('pos.service-status'), ['is_service_open' => true, 'reason' => 'Buka'])->assertRedirect();
    app(AcceptNewOrders::class)->authorize($outlet->refresh());

    $this->post(route('pos.service-status'), ['is_service_open' => false, 'reason' => 'Antrean penuh'])->assertRedirect();
    expect(fn () => app(AcceptNewOrders::class)->authorize($outlet->refresh()))
        ->toThrow(HttpException::class, 'OUTLET_PAUSED');
    $this->assertDatabaseHas('outlets', ['id' => $outlet->getKey(), 'service_paused_reason' => 'Antrean penuh']);
    $this->assertDatabaseHas('orders', ['id' => $order->getKey(), 'order_status' => 'OPEN']);
    $this->assertDatabaseHas('audit_logs', ['action' => 'outlet.service_status_changed', 'reason' => 'Antrean penuh']);
});

it('updates a shared option across products and rejects invalid or unscoped catalog changes', function () {
    $outlet = Outlet::factory()->create();
    $manager = User::factory()->staff($outlet, 'MANAGER')->create();
    $barista = User::factory()->staff($outlet, 'BARISTA')->create();
    $this->actingAs($manager)->withSession(['token_version' => 0]);
    $this->post(route('manager.catalog.store', 'categories'), ['name' => 'Kopi', 'is_active' => true, 'sort_order' => 0])->assertRedirect();
    $categoryId = DB::table('categories')->value('id');
    $this->postJson(route('manager.catalog.store', 'modifier-groups'), [
        'name' => 'Susu', 'is_required' => true, 'min_select' => 0, 'max_select' => 1, 'sort_order' => 0,
    ])->assertUnprocessable();
    $this->post(route('manager.catalog.store', 'modifier-groups'), [
        'name' => 'Susu', 'is_required' => true, 'min_select' => 1, 'max_select' => 1, 'sort_order' => 0,
    ])->assertRedirect();
    $group = ModifierGroup::query()->sole();

    foreach (['Oat' => 5000, 'Sapi' => 0] as $name => $delta) {
        $this->post(route('manager.catalog.store', 'modifier-options'), [
            'name' => $name, 'modifier_group_id' => $group->getKey(), 'price_delta' => $delta,
            'is_active' => true, 'sort_order' => 0,
        ])->assertRedirect();
    }

    foreach (['Latte', 'Cappuccino'] as $name) {
        $this->post(route('manager.catalog.store', 'products'), [
            'name' => $name, 'category_id' => $categoryId, 'base_price' => 35000,
            'is_active' => true, 'modifier_group_ids' => [$group->getKey()],
        ])->assertRedirect();
    }

    $foreignUser = User::factory()->staff(Outlet::factory()->create(), 'MANAGER')->create();
    $this->actingAs($foreignUser)->withSession(['token_version' => 0])
        ->postJson(route('manager.catalog.store', 'products'), [
            'name' => 'Kopi lain', 'category_id' => $categoryId, 'base_price' => 30000, 'is_active' => true,
        ])->assertJsonValidationErrors('category_id');

    $this->actingAs($barista)->withSession(['token_version' => 0]);
    $checker = app(ItemAvailabilityChecker::class);
    $oat = ModifierOption::query()->where('name', 'Oat')->sole();
    $dairy = ModifierOption::query()->where('name', 'Sapi')->sole();
    $latte = Product::query()->where('name', 'Latte')->sole();
    $base = new Money($latte->getAttribute('base_price'));
    expect($checker->allows($latte, [$oat->getKey()]))->toBeTrue()
        ->and($checker->allows($latte, [$dairy->getKey()]))->toBeTrue()
        ->and(PriceBreakdown::calculate($base->plus(new Money($oat->getAttribute('price_delta'))), 0, 0, false, Rounding::None)->total->rupiah)->toBe(40000)
        ->and(PriceBreakdown::calculate($base->plus(new Money($dairy->getAttribute('price_delta'))), 0, 0, false, Rounding::None)->total->rupiah)->toBe(35000);
    $this->patch(route('kds.availability'), ['kind' => 'option', 'id' => $oat->getKey(), 'is_available' => false])->assertRedirect();

    foreach (Product::all() as $product) {
        expect($checker->allows($product, [$oat->getKey()]))->toBeFalse()
            ->and($checker->allows($product, [$dairy->getKey()]))->toBeTrue()
            ->and($checker->allows($product, []))->toBeFalse();
    }

    $this->patch(route('kds.availability'), ['kind' => 'option', 'id' => $dairy->getKey(), 'is_available' => false])->assertRedirect();
    expect(Product::all()->every(fn (Product $product) => ! $checker->allows($product)))->toBeTrue();
});
