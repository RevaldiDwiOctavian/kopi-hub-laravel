<?php

namespace Tests;

use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\OutletPricingVersion;
use App\Domains\Outlet\Table;
use App\Models\User;
use Illuminate\Support\Str;

trait CreatesPilotOrders
{
    /**
     * @return array{order: Order, cashier: User, outlet: Outlet, table: Table}
     */
    protected function createPilotOrder(): array
    {
        $outlet = Outlet::factory()->create();
        $cashier = User::factory()->staff($outlet)->create();
        $table = Table::query()->create([
            'outlet_id' => $outlet->getKey(),
            'table_number' => '07',
            'qr_token' => Str::random(48),
        ]);

        OutletPricingVersion::query()->create([
            'outlet_id' => $outlet->getKey(),
            'version' => 1,
            'tax_rate_bps' => 0,
            'service_charge_bps' => 0,
            'effective_from' => now(),
            'created_by' => $cashier->getKey(),
        ]);

        $order = Order::factory()->inOutlet($outlet, $table, 1)->create();

        return compact('order', 'cashier', 'outlet', 'table');
    }
}
