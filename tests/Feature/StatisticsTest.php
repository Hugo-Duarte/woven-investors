<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Investment;
use App\Models\Investor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

final class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function reportsAverageAgeOfInvestors(): void
    {
        $this->investor(age: 30, amounts: ['100.00']);
        $this->investor(age: 31, amounts: ['100.00']);
        $this->investor(age: 31, amounts: ['100.00']);

        $this->getJson(route('statistics.average-age'))
            ->assertOk()
            ->assertExactJson(['data' => ['average_age' => '30.67']]);
    }

    #[Test]
    public function reportsAverageInvestmentAmountPerInvestorAndPerInvestment(): void
    {
        $this->investor(age: 30, amounts: ['100.00', '200.00']);
        $this->investor(age: 40, amounts: ['600.00']);

        $this->getJson(route('statistics.average-investment-amount'))
            ->assertOk()
            ->assertExactJson(['data' => [
                'per_investor' => '450.00',
                'per_investment' => '300.00',
                'currency' => 'GBP',
            ]]);
    }

    #[Test]
    public function reportsTotalInvestments(): void
    {
        $this->investor(age: 30, amounts: ['100.00', '200.00']);
        $this->investor(age: 40, amounts: ['600.01']);

        $this->getJson(route('statistics.total-investments'))
            ->assertOk()
            ->assertExactJson(['data' => [
                'total_investments' => 3,
                'total_amount' => '900.01',
                'currency' => 'GBP',
            ]]);
    }

    #[Test]
    public function roundsAveragesHalfAwayFromZero(): void
    {
        $this->investor(age: 18, amounts: ['10.00']);
        $this->investor(age: 19, amounts: ['10.01']);
        collect(range(1, 6))->each(fn () => $this->investor(age: 18, amounts: []));

        $this->getJson(route('statistics.average-age'))->assertJsonPath('data.average_age', '18.13');
        $this->getJson(route('statistics.average-investment-amount'))
            ->assertJsonPath('data.per_investor', '10.01')
            ->assertJsonPath('data.per_investment', '10.01');
    }

    #[Test]
    public function reportsEmptyStatisticsBeforeAnyImport(): void
    {
        $this->getJson(route('statistics.average-age'))->assertJsonPath('data.average_age', null);
        $this->getJson(route('statistics.average-investment-amount'))
            ->assertJsonPath('data.per_investor', null)
            ->assertJsonPath('data.per_investment', null);
        $this->getJson(route('statistics.total-investments'))
            ->assertJsonPath('data.total_investments', 0)
            ->assertJsonPath('data.total_amount', '0.00');
    }

    private function investor(int $age, array $amounts): Investor
    {
        return Investor::factory()
            ->has(Investment::factory()
                ->count(count($amounts))
                ->state(new Sequence(...collect($amounts)->map(fn (string $amount, int $day): array => [
                    'amount' => $amount,
                    'investment_date' => CarbonImmutable::create(2024, 1, 1)->addDays($day)->toDateString(),
                ]))))
            ->create(['age' => $age]);
    }
}
