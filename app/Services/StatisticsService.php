<?php

declare(strict_types=1);

namespace App\Services;

use App\Dto\AverageAgeDto;
use App\Dto\AverageInvestmentAmountDto;
use App\Dto\TotalInvestmentsDto;
use App\Models\Investment;
use App\Models\Investor;

final class StatisticsService
{
    public function averageAge(): AverageAgeDto
    {
        return new AverageAgeDto(
            averageAge: Investor::query()->toBase()
                ->selectRaw($this->roundedAverage('SUM(age) * 100', 'COUNT(*)').' AS average_age')
                ->value('average_age'),
        );
    }

    public function averageInvestmentAmount(): AverageInvestmentAmountDto
    {
        $averages = Investment::query()->toBase()
            ->selectRaw($this->roundedAverage('SUM(amount) * 100', 'COUNT(DISTINCT investor_id)').' AS per_investor')
            ->selectRaw($this->roundedAverage('SUM(amount) * 100', 'COUNT(*)').' AS per_investment')
            ->first();

        return new AverageInvestmentAmountDto(
            perInvestor: $averages->per_investor,
            perInvestment: $averages->per_investment,
            currency: config('imports.currency'),
        );
    }

    public function totalInvestments(): TotalInvestmentsDto
    {
        $totals = Investment::query()->toBase()
            ->selectRaw('COUNT(*) AS investments')
            ->selectRaw('CAST(COALESCE(SUM(amount), 0) AS DECIMAL(20, 2)) AS amount')
            ->first();

        return new TotalInvestmentsDto(
            count: (int) $totals->investments,
            amount: $totals->amount,
            currency: config('imports.currency'),
        );
    }

    /**
     * MySQL's AVG() and "/" already round to 4 decimal places, so ROUND(AVG(x), 2) would round twice.
     * Integer division on hundredths rounds exactly once, half away from zero (all values are positive).
     */
    private function roundedAverage(string $sumInHundredths, string $count): string
    {
        return "CAST(((2 * {$sumInHundredths} + NULLIF({$count}, 0)) DIV (2 * NULLIF({$count}, 0))) / 100 AS DECIMAL(20, 2))";
    }
}
