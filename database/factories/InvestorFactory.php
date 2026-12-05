<?php

declare(strict_types=1);

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

final class InvestorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'external_id' => fake()->unique()->numberBetween(1, 9_999_999),
            'name' => fake()->name(),
            'age' => fake()->numberBetween(18, 90),
            'details_as_of' => fake()->date(),
        ];
    }
}
