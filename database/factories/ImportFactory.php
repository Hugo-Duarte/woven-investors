<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

final class ImportFactory extends Factory
{
    public function definition(): array
    {
        return [
            'original_filename' => 'investors.csv',
            'path' => 'imports/'.fake()->uuid().'.csv',
            'status' => ImportStatus::Pending,
        ];
    }
}
