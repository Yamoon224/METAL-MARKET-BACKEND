<?php

namespace Database\Factories;

use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $total = fake()->numberBetween(5000, 200000);

        return [
            'reference' => 'CMD-'.Str::upper(Str::random(8)),
            'customer_name' => fake()->name(),
            'customer_phone' => '07'.fake()->numerify('########'),
            'delivery_address' => fake()->streetAddress(),
            'commune' => fake()->city(),
            'notes' => null,
            'status' => Order::STATUS_PENDING,
            'payment_method' => 'cash_on_delivery',
            'subtotal' => $total,
            'total' => $total,
        ];
    }
}
