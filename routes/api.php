<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\ImportController;
use App\Http\Controllers\Api\V1\ImportErrorController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::apiResource('imports', ImportController::class)->only(['store', 'show']);
    Route::apiResource('imports.errors', ImportErrorController::class)->only(['index']);
});
