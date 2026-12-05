<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Symfony\Component\HttpKernel\Exception\NotAcceptableHttpException;

final class IndexInvestorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'format' => ['nullable', 'in:json,csv'],
            'cursor' => ['nullable', 'string'],
        ];
    }

    public function perPage(): int
    {
        return $this->integer('per_page', 100);
    }

    public function wantsCsv(): bool
    {
        if ($this->filled('format')) {
            return $this->query('format') === 'csv';
        }

        return match ($this->prefers(['application/json', 'text/csv'])) {
            'application/json' => false,
            'text/csv' => true,
            default => throw new NotAcceptableHttpException('Supported formats: application/json, text/csv.'),
        };
    }
}
