<?php

use App\Domains\Catalog\Category;
use App\Domains\Catalog\ModifierGroup;
use App\Domains\Catalog\ModifierOption;
use App\Domains\Catalog\Product;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use Inertia\Testing\AssertableInertia;

it('shows only its active outlet catalog and reports unavailable modifiers and products', function () {
    $outlet = Outlet::factory()->create(['is_service_open' => true]);
    $otherOutlet = Outlet::factory()->create();
    $qr = bin2hex(random_bytes(32));
    Table::query()->create(['outlet_id' => $outlet->id, 'qr_token' => $qr, 'table_number' => '07']);

    $category = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Kopi']);
    $hidden = Category::query()->create(['outlet_id' => $outlet->id, 'name' => 'Tersembunyi', 'is_active' => false]);
    $other = Category::query()->create(['outlet_id' => $otherOutlet->id, 'name' => 'Outlet lain']);
    Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $hidden->id, 'name' => 'Kopi lama', 'base_price' => 20_000]);
    Product::query()->create(['outlet_id' => $otherOutlet->id, 'category_id' => $other->id, 'name' => 'Kopi lain', 'base_price' => 20_000]);
    Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Kopi arsip', 'base_price' => 20_000, 'is_active' => false]);
    $latte = Product::query()->create(['outlet_id' => $outlet->id, 'category_id' => $category->id, 'name' => 'Latte', 'base_price' => 25_000]);
    $group = ModifierGroup::query()->create(['outlet_id' => $outlet->id, 'name' => 'Susu', 'is_required' => true, 'min_select' => 1, 'max_select' => 1]);
    $latte->modifierGroups()->attach($group);
    $group->options()->save(new ModifierOption(['outlet_id' => $outlet->id, 'name' => 'Oat', 'price_delta' => 4_000, 'is_available' => false]));
    $fresh = $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Sapi']);
    $group->options()->create(['outlet_id' => $outlet->id, 'name' => 'Lama', 'is_active' => false]);

    $this->get(route('guest.menu'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('cartScope', null)->has('categories', 0)->etc());
    $this->get(route('tables.scan', $qr))->assertRedirect(route('guest.menu'));
    $menu = $this->get(route('guest.menu'))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('TableLanding')
        ->where('tableNumber', '07')
        ->where('serviceOpen', true)
        ->has('categories', 1)
        ->has('categories.0.products', 1)
        ->where('categories.0.products.0.id', $latte->public_id)
        ->where('categories.0.products.0.available', true)
        ->where('categories.0.products.0.groups.0.min', 1)
        ->has('categories.0.products.0.groups.0.options', 2)
        ->where('categories.0.products.0.groups.0.options.0.priceDelta', 4000)
        ->where('categories.0.products.0.groups.0.options.0.available', false)
        ->missing('qrToken')->etc());

    $fresh->update(['is_available' => false]);
    $this->get(route('guest.menu'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('categories.0.products.0.available', false)
        ->where('cartScope', $menu->inertiaProps('cartScope'))->etc());
});

it('keeps the catalog visible during a pause and separates cart scopes between table visits', function () {
    $outlet = Outlet::factory()->create(['is_service_open' => false, 'service_paused_reason' => 'Antrean penuh']);
    $firstQr = bin2hex(random_bytes(32));
    $secondQr = bin2hex(random_bytes(32));
    Table::query()->create(['outlet_id' => $outlet->id, 'qr_token' => $firstQr, 'table_number' => '07']);
    Table::query()->create(['outlet_id' => $outlet->id, 'qr_token' => $secondQr, 'table_number' => '09']);

    $this->get(route('tables.scan', $firstQr))->assertRedirect();
    $first = $this->get(route('guest.menu'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('tableNumber', '07')->where('serviceOpen', false)->where('pauseReason', 'Antrean penuh')->etc());
    $this->get(route('tables.scan', $secondQr))->assertRedirect();
    $second = $this->get(route('guest.menu'))->assertInertia(fn (AssertableInertia $page) => $page
        ->where('tableNumber', '09')->where('serviceOpen', false)->etc());

    expect($first->inertiaProps('cartScope'))->toBeString()->not->toBe($second->inertiaProps('cartScope'));
});
