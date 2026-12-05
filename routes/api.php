<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\ImportErrorController;
use App\Http\Controllers\Api\V1\InvestorController;
use App\Http\Controllers\Api\V1\StatisticsController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('imports', ImportController::class)->only(['store', 'show']);
    Route::apiResource('imports.errors', ImportErrorController::class)->only(['index']);
    Route::apiResource('investors', InvestorController::class)->only(['index']);

    Route::controller(StatisticsController::class)->prefix('statistics')->name('statistics.')->group(function (): void {
        Route::get('average-age', 'averageAge')->name('average-age');
        Route::get('average-investment-amount', 'averageInvestmentAmount')->name('average-investment-amount');
        Route::get('total-investments', 'totalInvestments')->name('total-investments');
    });
});
