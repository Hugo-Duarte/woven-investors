<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Import;
use App\Services\Import\InvestorImportService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

final class ProcessInvestorImport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public function __construct(
        public Import $import,
    ) {}

    public function backoff(): array
    {
        return [10, 60];
    }

    public function middleware(): array
    {
        return [new WithoutOverlapping($this->import->id)->expireAfter($this->timeout)];
    }

    public function handle(InvestorImportService $service): void
    {
        $service->process($this->import);
    }

    public function failed(?Throwable $exception): void
    {
        app(InvestorImportService::class)->fail($this->import, $exception);
    }
}
