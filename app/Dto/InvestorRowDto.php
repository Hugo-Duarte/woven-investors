<?php

declare(strict_types=1);

namespace App\Dto;

use Carbon\CarbonImmutable;

final readonly class InvestorRowDto
{
    public function __construct(
        public int $line,
        public int $externalId,
        public string $name,
        public int $age,
        public string $amount,
        public CarbonImmutable $investmentDate,
    ) {}
}
