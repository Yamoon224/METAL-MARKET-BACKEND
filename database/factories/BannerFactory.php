<?php

namespace Database\Factories;

use App\Models\Banner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Banner>
 */
class BannerFactory extends Factory
{
    protected $model = Banner::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement([
                'Fer à béton du Ø8 au Ø16',
                'Tôles et bac acier pour une toiture solide',
                'Quincaillerie pour tous vos chantiers',
            ]),
            'subtitle' => fake()->sentence(8),
            'discount_label' => 'Jusqu\'à -'.fake()->numberBetween(5, 25).'%',
            'image_path' => '/images/banners/'.fake()->uuid().'.jpg',
            'cta_label' => 'Voir les produits',
            'cta_link' => '/produits',
            'sort_order' => fake()->numberBetween(0, 10),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
