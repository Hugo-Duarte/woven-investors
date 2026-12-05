<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ImportStatus;
use App\Jobs\ProcessInvestorImport;
use App\Models\Import;
use App\Models\ImportError;
use App\Models\Investment;
use App\Models\Investor;
use App\Services\Import\InvestorImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\InvestorRows;
use Tests\TestCase;

final class ImportInvestorsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
    }

    #[Test]
    public function uploadQueuesImportAndReturnsAccepted(): void
    {
        Queue::fake();

        $response = $this->upload(InvestorRows::csv(InvestorRows::VALID));

        $import = Import::sole();
        $response->assertAccepted()
            ->assertHeader('Location', route('imports.show', $import))
            ->assertJsonPath('data.id', $import->id)
            ->assertJsonPath('data.status', ImportStatus::Pending->value);
        Storage::assertExists($import->path);
        Queue::assertPushed(ProcessInvestorImport::class, fn (ProcessInvestorImport $job): bool => $job->import->is($import));
    }

    #[Test]
    #[DataProvider('malformedFiles')]
    public function rejectsMalformedFileImmediately(string $contents): void
    {
        Queue::fake();

        $this->upload($contents)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertDatabaseCount('imports', 0);
        Queue::assertNothingPushed();
    }

    public static function malformedFiles(): array
    {
        return [
            'wrong header' => ["id,full_name,age,amount,date\n1001,Daniel Nelson,28,328085.43,13-11-2024\n"],
            'header only' => [InvestorRows::csv()],
            'empty file' => [''],
        ];
    }

    #[Test]
    public function importsSampleFileEndToEnd(): void
    {
        $sample = new UploadedFile(base_path('tests/Fixtures/investors.csv'), 'investors.csv', 'text/csv', null, true);

        $response = $this->post(route('imports.store'), ['file' => $sample], ['Accept' => 'application/json']);

        $response->assertAccepted()
            ->assertJsonPath('data.status', ImportStatus::Completed->value)
            ->assertJsonPath('data.rows_total', 200)
            ->assertJsonPath('data.rows_imported', 200)
            ->assertJsonPath('data.rows_rejected', 0);
        $this->getJson($response->headers->get('Location'))->assertOk()->assertJsonPath('data.status', ImportStatus::Completed->value);
        $this->assertDatabaseCount('investors', 200);
        $this->assertDatabaseCount('investments', 200);
        $this->assertSame('103479271.28', (string) Investment::query()->sum('amount'));
    }

    #[Test]
    public function reimportingSameFileDoesNotDuplicate(): void
    {
        $csv = InvestorRows::csv(InvestorRows::VALID, InvestorRows::make(['investment_date' => '14-11-2024']));

        $this->upload($csv);
        $this->upload($csv);

        $this->assertDatabaseCount('investors', 1);
        $this->assertDatabaseCount('investments', 2);
    }

    #[Test]
    public function groupsRowsWithSameInvestorIdIntoOneInvestor(): void
    {
        $this->upload(InvestorRows::csv(
            InvestorRows::VALID,
            InvestorRows::make(['investment_date' => '14-11-2024']),
            InvestorRows::make(['investor_id' => '1002']),
        ));

        $this->assertDatabaseCount('investors', 2);
        $this->assertSame(2, Investor::query()->firstWhere('external_id', 1001)->investments()->count());
    }

    #[Test]
    public function rejectsDuplicateInvestorAndDateInSameFile(): void
    {
        $response = $this->upload(InvestorRows::csv(
            InvestorRows::VALID,
            InvestorRows::make(['investment_amount' => '1.00']),
        ));

        $response->assertJsonPath('data.status', ImportStatus::CompletedWithErrors->value)
            ->assertJsonPath('data.rows_imported', 1)
            ->assertJsonPath('data.rows_rejected', 1);
        $this->assertSame(InvestorRows::VALID['investment_amount'], Investment::sole()->amount);
        $this->assertStringContainsString('line 2', ImportError::sole()->reason);
    }

    #[Test]
    public function listsRejectedRowsWithLineAndReason(): void
    {
        $this->upload(InvestorRows::csv(
            InvestorRows::VALID,
            InvestorRows::make(['investor_id' => '1002', 'age' => '17']),
        ));

        $this->getJson(route('imports.errors.index', Import::sole()))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.line', 3)
            ->assertJsonPath('data.0.investor_id', '1002')
            ->assertJsonPath('data.0.reason', 'The age field must be between 18 and 120.');
        $this->assertDatabaseCount('investments', 1);
    }

    #[Test]
    #[DataProvider('chunkSizes')]
    public function laterDatedRowUpdatesInvestorDetails(int $chunkSize): void
    {
        config(['imports.chunk_size' => $chunkSize]);

        $this->upload(InvestorRows::csv(
            InvestorRows::make(['name' => 'Daniel Nelson-Smith', 'age' => '29', 'investment_date' => '01-01-2025']),
            InvestorRows::VALID,
        ));

        $investor = Investor::sole();
        $this->assertSame('Daniel Nelson-Smith', $investor->name);
        $this->assertSame(29, $investor->age);
        $this->assertSame('2025-01-01', $investor->details_as_of->toDateString());
    }

    public static function chunkSizes(): array
    {
        return [
            'within one chunk' => [1000],
            'across chunks' => [1],
        ];
    }

    #[Test]
    public function retryDoesNotDoubleCount(): void
    {
        $this->upload(InvestorRows::csv(
            InvestorRows::VALID,
            InvestorRows::make(['investor_id' => '1002', 'age' => '17']),
        ));
        $import = Import::sole();

        $this->app->make(InvestorImportService::class)->process($import);

        $import->refresh();
        $this->assertSame([2, 1, 1], [$import->rows_total, $import->rows_imported, $import->rows_rejected]);
        $this->assertDatabaseCount('import_errors', 1);
        $this->assertDatabaseCount('investments', 1);
    }

    private function upload(string $csv): TestResponse
    {
        return $this->post(
            route('imports.store'),
            ['file' => UploadedFile::fake()->createWithContent('investors.csv', $csv)],
            ['Accept' => 'application/json'],
        );
    }
}
