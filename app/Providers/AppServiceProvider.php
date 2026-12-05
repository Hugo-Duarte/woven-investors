<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Fail fast on lazy loading (N+1), discarded and missing attributes while developing and testing.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
