<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    protected $model = ProductVariant::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $label = fake()->randomElement([
            'Ø8 - barre 12 m',
            'Ø10 - barre 12 m',
            'Ø12 - barre 12 m',
            'Ø14 - barre 12 m',
            'Ø16 - barre 12 m',
            'Standard',
        ]);

        $price = fake()->numberBetween(2000, 150000);

        return [
            'product_id' => Product::factory(),
            'label' => $label,
            'sku' => strtoupper(fake()->unique()->bothify('VAR-####-??')),
            'unit' => fake()->randomElement(['barre', 'pièce', 'kg', 'rouleau', 'sac']),
            'price' => $price,
            'compare_at_price' => null,
            'stock_quantity' => fake()->numberBetween(0, 500),
            'is_active' => true,
        ];
    }

    public function onSale(): static
    {
        return $this->state(function (array $attributes) {
            $price = $attributes['price'] ?? fake()->numberBetween(2000, 150000);

            return [
                'price' => $price,
                'compare_at_price' => (int) round($price * fake()->randomFloat(2, 1.1, 1.3)),
            ];
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
