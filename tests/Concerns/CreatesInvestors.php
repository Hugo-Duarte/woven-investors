<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Investment;
use App\Models\Investor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Sequence;

trait CreatesInvestors
{
    private function investor(array $amounts, array $attributes = []): Investor
    {
        return Investor::factory()
            ->has(Investment::factory()
                ->count(count($amounts))
                ->state(new Sequence(...collect($amounts)->map(fn (string $amount, int $day): array => [
                    'amount' => $amount,
                    'investment_date' => CarbonImmutable::create(2024, 1, 1)->addDays($day)->toDateString(),
                ]))))
            ->create($attributes);
    }
}
