<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesInvestors;
use Tests\TestCase;

final class StatisticsTest extends TestCase
{
    use CreatesInvestors;
    use RefreshDatabase;

    #[Test]
    public function reportsAverageAgeOfInvestors(): void
    {
        $this->investor(['100.00'], ['age' => 30]);
        $this->investor(['100.00'], ['age' => 31]);
        $this->investor(['100.00'], ['age' => 31]);

        $this->getJson(route('statistics.average-age'))
            ->assertOk()
            ->assertExactJson(['data' => ['average_age' => '30.67']]);
    }

    #[Test]
    public function reportsAverageInvestmentAmountPerInvestorAndPerInvestment(): void
    {
        $this->investor(['100.00', '200.00'], ['age' => 30]);
        $this->investor(['600.00'], ['age' => 40]);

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
        $this->investor(['100.00', '200.00'], ['age' => 30]);
        $this->investor(['600.01'], ['age' => 40]);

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
        $this->investor(['10.00'], ['age' => 18]);
        $this->investor(['10.01'], ['age' => 19]);
        collect(range(1, 6))->each(fn () => $this->investor([], ['age' => 18]));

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
}
