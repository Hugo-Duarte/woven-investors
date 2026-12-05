<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class TotalInvestmentsDto
{
    public function __construct(
        public int $count,
        public string $amount,
        public string $currency,
    ) {}
}
