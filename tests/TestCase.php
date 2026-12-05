<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase wipes tables: refuse to run against anything but a dedicated test database.
        $database = (string) DB::connection()->getDatabaseName();

        if (! Str::endsWith($database, '_test')) {
            throw new RuntimeException("Refusing to run tests against database [{$database}]; its name must end in _test.");
        }
    }
}
