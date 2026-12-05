<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ImportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status,
            'original_filename' => $this->original_filename,
            'rows_total' => $this->rows_total,
            'rows_imported' => $this->rows_imported,
            'rows_rejected' => $this->rows_rejected,
            'started_at' => $this->started_at?->toIso8601String(),
            'finished_at' => $this->finished_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'links' => [
                'self' => route('imports.show', $this->resource),
                'errors' => route('imports.errors.index', $this->resource),
            ],
        ];
    }
}
