<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Import;
use Illuminate\Database\Eloquent\Factories\Factory;

final class ImportErrorFactory extends Factory
{
    public function definition(): array
    {
        return [
            'import_id' => Import::factory(),
            'line' => fake()->numberBetween(2, 10_000),
            'external_id' => (string) fake()->numberBetween(1, 9_999_999),
            'reason' => 'The investment date field must match the format d-m-Y.',
        ];
    }
}
