<?php

declare(strict_types=1);

namespace App\Dto;

final readonly class RowErrorDto
{
    public function __construct(
        public int $line,
        public ?string $externalId,
        public string $reason,
    ) {}
}
