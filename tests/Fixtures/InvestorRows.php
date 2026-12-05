<?php

declare(strict_types=1);

namespace Tests\Fixtures;

final class InvestorRows
{
    public const array VALID = [
        'investor_id' => '1001',
        'name' => 'Daniel Nelson',
        'age' => '28',
        'investment_amount' => '328085.43',
        'investment_date' => '13-11-2024',
    ];

    public static function make(array $overrides = []): array
    {
        return [...self::VALID, ...$overrides];
    }

    public static function csv(array ...$rows): string
    {
        return collect([array_keys(self::VALID), ...$rows])
            ->map(fn (array $row): string => collect($row)->implode(','))
            ->implode("\n")."\n";
    }
}
