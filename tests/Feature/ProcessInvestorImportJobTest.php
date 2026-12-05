<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ImportStatus;
use App\Jobs\ProcessInvestorImport;
use App\Models\Import;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Tests\TestCase;

final class ProcessInvestorImportJobTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function jobDeclaresRetryAndFailureBehaviour(): void
    {
        $job = new ProcessInvestorImport(Import::factory()->create());

        $this->assertSame(3, $job->tries);
        $this->assertSame([10, 60], $job->backoff());
        $this->assertSame(600, $job->timeout);
        $this->assertInstanceOf(WithoutOverlapping::class, $job->middleware()[0]);
    }

    #[Test]
    public function failedJobMarksImportAsFailed(): void
    {
        $import = Import::factory()->create();

        new ProcessInvestorImport($import)->failed(new RuntimeException('Disk unavailable'));

        $import->refresh();
        $this->assertSame(ImportStatus::Failed, $import->status);
        $this->assertNotNull($import->finished_at);
    }
}
