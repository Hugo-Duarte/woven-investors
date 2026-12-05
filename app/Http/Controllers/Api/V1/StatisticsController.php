<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\AverageAgeResource;
use App\Http\Resources\AverageInvestmentAmountResource;
use App\Http\Resources\TotalInvestmentsResource;
use App\Services\StatisticsService;

final class StatisticsController extends Controller
{
    public function __construct(
        private readonly StatisticsService $statistics,
    ) {}

    public function averageAge(): AverageAgeResource
    {
        return AverageAgeResource::make($this->statistics->averageAge());
    }

    public function averageInvestmentAmount(): AverageInvestmentAmountResource
    {
        return AverageInvestmentAmountResource::make($this->statistics->averageInvestmentAmount());
    }

    public function totalInvestments(): TotalInvestmentsResource
    {
        return TotalInvestmentsResource::make($this->statistics->totalInvestments());
    }
}
