<?php

namespace Database\Seeders;

use App\Domains\Catalog\Category;
use App\Domains\Catalog\Product;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\OutletPricingVersion;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $outlet = Outlet::query()->firstOrCreate(['name' => 'KopiHub Demo']);

        $manager = User::query()->where('email', 'test@example.com')->first()
            ?? User::factory()->staff($outlet, 'MANAGER')->create([
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        if ($manager->getAttribute('outlet_id') !== $outlet->getKey()) {
            return;
        }

        OutletPricingVersion::query()->firstOrCreate([
            'outlet_id' => $outlet->getKey(),
            'version' => 1,
        ], [
            'tax_rate_bps' => 0,
            'service_charge_bps' => 0,
            'effective_from' => now(),
            'created_by' => $manager->getKey(),
        ]);

        $category = Category::query()->firstOrCreate([
            'outlet_id' => $outlet->getKey(),
            'name' => 'Coffee',
        ]);

        Product::query()->firstOrCreate([
            'outlet_id' => $outlet->getKey(),
            'category_id' => $category->getKey(),
            'name' => 'Latte',
        ], [
            'base_price' => 35000,
        ]);
    }
}
