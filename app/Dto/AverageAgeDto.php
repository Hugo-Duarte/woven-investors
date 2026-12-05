<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class AverageAgeDto
{
    public function __construct(
        public ?string $averageAge,
    ) {}
}
