<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CreatesInvestors;
use Tests\TestCase;

final class InvestorsTest extends TestCase
{
    use CreatesInvestors;
    use RefreshDatabase;

    #[Test]
    public function listsInvestorsWithTotalsUsingCursorPagination(): void
    {
        $this->investor(['100.00', '200.00'], ['external_id' => 1001, 'name' => 'Daniel Nelson', 'age' => 28]);
        $this->investor(['50.00'], ['external_id' => 1002]);
        $this->investor(['75.00'], ['external_id' => 1003]);

        $firstPage = $this->getJson(route('investors.index', ['per_page' => 1]));

        $firstPage->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0', [
                'investor_id' => 1001,
                'name' => 'Daniel Nelson',
                'age' => 28,
                'investments_count' => 2,
                'total_investment_amount' => '300.00',
            ]);
        $this->getJson($firstPage->json('links.next'))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.investor_id', 1002);
    }

    #[Test]
    public function rejectsPageSizeAboveLimit(): void
    {
        $this->getJson(route('investors.index', ['per_page' => 1001]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    #[Test]
    #[DataProvider('csvRequests')]
    public function exportsCsvWhenRequested(array $query, array $headers): void
    {
        $this->investor(['100.00', '200.00'], ['external_id' => 1001, 'name' => 'Daniel Nelson', 'age' => 28]);
        $this->investor(['50.00'], ['external_id' => 1002, 'name' => 'Henry Gill', 'age' => 38]);

        $response = $this->get(route('investors.index', $query), $headers);

        $response->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=utf-8')
            ->assertDownload('investors.csv');
        $this->assertSame(
            "investor_id,name,age,investments_count,total_investment_amount\n"
            ."1001,\"Daniel Nelson\",28,2,300.00\n"
            ."1002,\"Henry Gill\",38,1,50.00\n",
            $response->streamedContent(),
        );
    }

    public static function csvRequests(): array
    {
        return [
            'Accept header' => [[], ['Accept' => 'text/csv']],
            'format parameter' => [['format' => 'csv'], ['Accept' => 'application/json']],
        ];
    }

    #[Test]
    public function escapesSpreadsheetFormulasInCsvExport(): void
    {
        $this->investor(['50.00'], ['external_id' => 1001, 'name' => '=HYPERLINK("http://example.com")', 'age' => 30]);

        $csv = $this->get(route('investors.index', ['format' => 'csv']))->streamedContent();

        $this->assertStringContainsString("\"'=HYPERLINK(\"\"http://example.com\"\")\"", $csv);
    }

    #[Test]
    public function rejectsUnsupportedAcceptType(): void
    {
        $this->get(route('investors.index'), ['Accept' => 'application/xml'])
            ->assertStatus(406)
            ->assertJsonStructure(['message']);
    }
}
