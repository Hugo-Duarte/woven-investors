<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class AverageInvestmentAmountDto
{
    public function __construct(
        public ?string $perInvestor,
        public ?string $perInvestment,
        public string $currency,
    ) {}
}
