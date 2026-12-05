<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Investor extends Model
{
    use HasFactory;

    protected $fillable = [
        'external_id',
        'name',
        'age',
        'details_as_of',
    ];

    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }

    #[Scope]
    protected function withInvestmentTotals(Builder $query): void
    {
        $query->withCount('investments')->withSum('investments', 'amount');
    }

    protected function casts(): array
    {
        return [
            'external_id' => 'integer',
            'age' => 'integer',
            'details_as_of' => 'immutable_date',
        ];
    }
}
