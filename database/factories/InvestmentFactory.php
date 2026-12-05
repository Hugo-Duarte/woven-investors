<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Investor;
use Illuminate\Database\Eloquent\Factories\Factory;

final class InvestmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'investor_id' => Investor::factory(),
            'amount' => sprintf('%d.%02d', fake()->numberBetween(100, 1_000_000), fake()->numberBetween(0, 99)),
            'investment_date' => fake()->date(),
        ];
    }
}
