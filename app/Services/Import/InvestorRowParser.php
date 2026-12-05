<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Dto\InvestorRowDto;
use App\Dto\RowErrorDto;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Factory as ValidatorFactory;
use Illuminate\Support\Str;

final class InvestorRowParser
{
    public function __construct(
        private readonly ValidatorFactory $validator,
    ) {}

    public function parse(array $row, int $line): InvestorRowDto|RowErrorDto
    {
        $row = collect($row)->map(fn (mixed $value): mixed => is_string($value) ? Str::trim($value) : $value)->all();

        $validator = $this->validator->make($row, [
            'investor_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255'],
            'age' => ['required', 'integer', 'between:18,120'],
            'investment_amount' => ['required', 'decimal:0,2', 'gt:0', 'lt:10000000000000'],
            'investment_date' => ['required', 'date_format:d-m-Y'],
        ]);

        if ($validator->fails()) {
            return new RowErrorDto(
                line: $line,
                externalId: filled($row['investor_id'] ?? null) ? (string) $row['investor_id'] : null,
                reason: collect($validator->errors()->all())->implode(' '),
            );
        }

        return new InvestorRowDto(
            line: $line,
            externalId: (int) $row['investor_id'],
            name: $row['name'],
            age: (int) $row['age'],
            amount: $this->normaliseAmount($row['investment_amount']),
            investmentDate: CarbonImmutable::createFromFormat('!d-m-Y', $row['investment_date']),
        );
    }

    private function normaliseAmount(string $amount): string
    {
        $amount = Str::ltrim($amount, '+');
        $whole = Str::ltrim(Str::before($amount, '.'), '0') ?: '0';
        $fraction = Str::contains($amount, '.') ? Str::after($amount, '.') : '';

        return $whole.'.'.Str::padRight($fraction, 2, '0');
    }
}
