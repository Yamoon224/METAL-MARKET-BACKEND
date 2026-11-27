<?php

namespace Database\Factories;

use App\Models\QuoteRequest;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<QuoteRequest>
 */
class QuoteRequestFactory extends Factory
{
    protected $model = QuoteRequest::class;

    public function definition(): array
    {
        return [
            'reference' => 'DEV-'.Str::upper(Str::random(8)),
            'customer_name' => fake()->name(),
            'customer_phone' => fake()->numerify('07########'),
            'project_description' => fake()->sentence(12),
            'desired_items' => fake()->boolean(70) ? fake()->sentence(8) : null,
            'status' => QuoteRequest::STATUS_NEW,
        ];
    }
}
