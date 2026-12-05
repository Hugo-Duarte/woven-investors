<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Support\ServiceProvider;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        // `artisan serve` drops unlisted variables from the server's environment: without TEMP/TMP, Windows cannot
        // store uploads, and without the DB_* values from compose.yaml, Sail's web server connects to 127.0.0.1.
        ServeCommand::$passthroughVariables = [
            ...ServeCommand::$passthroughVariables,
            'TEMP', 'TMP', 'DB_HOST', 'DB_USERNAME', 'DB_PASSWORD',
        ];
    }
}
