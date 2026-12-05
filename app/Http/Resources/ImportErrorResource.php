<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ImportErrorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'line' => $this->line,
            'investor_id' => $this->external_id,
            'reason' => $this->reason,
        ];
    }
}
