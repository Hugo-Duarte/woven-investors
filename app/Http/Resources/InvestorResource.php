<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class InvestorResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'investor_id' => $this->external_id,
            'name' => $this->name,
            'age' => $this->age,
            'investments_count' => $this->investments_count,
            'total_investment_amount' => $this->investments_sum_amount ?? '0.00',
        ];
    }
}
