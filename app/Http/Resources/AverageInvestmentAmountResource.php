<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class AverageInvestmentAmountResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'per_investor' => $this->perInvestor,
            'per_investment' => $this->perInvestment,
            'currency' => $this->currency,
        ];
    }
}
