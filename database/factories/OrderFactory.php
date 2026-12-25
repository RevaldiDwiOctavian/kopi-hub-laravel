<?php

namespace Database\Factories;

use App\Domains\Ordering\Order;
use App\Domains\Outlet\Outlet;
use App\Domains\Outlet\Table;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'short_code' => fake()->unique()->bothify('??###'),
            'payment_flow' => 'PAY_AT_OUTLET_PREPAID',
            'subtotal' => 35000,
            'service_charge' => 0,
            'tax_amount' => 0,
            'rounding_adjustment' => 0,
            'grand_total' => 35000,
            'pricing_snapshot' => [],
            'placed_at' => now(),
            'payment_expires_at' => now()->addMinutes(15),
        ];
    }

    public function inOutlet(Outlet $outlet, Table $table, int $pricingVersion): static
    {
        return $this->state([
            'outlet_id' => $outlet->getKey(),
            'table_id' => $table->getKey(),
            'pricing_config_version' => $pricingVersion,
        ]);
    }
}
