<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Import;

use App\Dto\InvestorRowDto;
use App\Dto\RowErrorDto;
use App\Services\Import\InvestorRowParser;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\Fixtures\InvestorRows;
use Tests\TestCase;

final class InvestorRowParserTest extends TestCase
{
    private const int LINE = 2;

    private InvestorRowParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parser = $this->app->make(InvestorRowParser::class);
    }

    #[Test]
    public function parsesValidRow(): void
    {
        $result = $this->parseValid(InvestorRows::VALID);

        $this->assertEquals(new InvestorRowDto(
            line: self::LINE,
            externalId: 1001,
            name: 'Daniel Nelson',
            age: 28,
            amount: '328085.43',
            investmentDate: CarbonImmutable::create(2024, 11, 13),
        ), $result);
    }

    #[Test]
    public function trimsWhitespaceAroundValues(): void
    {
        $padded = collect(InvestorRows::VALID)->map(fn (string $value): string => "  {$value} ")->all();

        $this->assertEquals($this->parseValid(InvestorRows::VALID), $this->parseValid($padded));
    }

    #[Test]
    public function readsAmbiguousDateAsDayFirst(): void
    {
        $result = $this->parseValid(InvestorRows::make(['investment_date' => '07-02-2024']));

        $this->assertSame('2024-02-07', $result->investmentDate->toDateString());
    }

    #[Test]
    public function rejectsImpossibleDate(): void
    {
        $result = $this->parseInvalid(InvestorRows::make(['investment_date' => '31-02-2024']));

        $this->assertSame(self::LINE, $result->line);
        $this->assertSame(InvestorRows::VALID['investor_id'], $result->externalId);
        $this->assertStringContainsString('investment date', $result->reason);
    }

    #[Test]
    #[DataProvider('amountsToNormalise')]
    public function normalisesAmountToTwoDecimals(string $amount, string $expected): void
    {
        $result = $this->parseValid(InvestorRows::make(['investment_amount' => $amount]));

        $this->assertSame($expected, $result->amount);
    }

    public static function amountsToNormalise(): array
    {
        return [
            'one decimal place' => ['1500.5', '1500.50'],
            'no decimal places' => ['1500', '1500.00'],
            'two decimal places' => ['1500.25', '1500.25'],
        ];
    }

    #[Test]
    #[DataProvider('malformedAmounts')]
    public function rejectsMalformedAmount(string $amount): void
    {
        $result = $this->parseInvalid(InvestorRows::make(['investment_amount' => $amount]));

        $this->assertStringContainsString('investment amount', $result->reason);
    }

    public static function malformedAmounts(): array
    {
        return [
            'three decimal places' => ['12.345'],
            'not a number' => ['abc'],
            'thousands separator' => ['1,000.00'],
            'negative' => ['-100.00'],
            'zero' => ['0'],
            'empty' => [''],
            'too large for DECIMAL(15,2)' => ['10000000000000.00'],
        ];
    }

    #[Test]
    #[DataProvider('agesOutOfRange')]
    public function rejectsAgeOutsideRange(string $age): void
    {
        $result = $this->parseInvalid(InvestorRows::make(['age' => $age]));

        $this->assertStringContainsString('age', $result->reason);
    }

    public static function agesOutOfRange(): array
    {
        return [
            'under 18' => ['17'],
            'over 120' => ['121'],
        ];
    }

    private function parseValid(array $row): InvestorRowDto
    {
        $result = $this->parser->parse($row, self::LINE);

        $this->assertInstanceOf(InvestorRowDto::class, $result);

        return $result;
    }

    private function parseInvalid(array $row): RowErrorDto
    {
        $result = $this->parser->parse($row, self::LINE);

        $this->assertInstanceOf(RowErrorDto::class, $result);

        return $result;
    }
}
