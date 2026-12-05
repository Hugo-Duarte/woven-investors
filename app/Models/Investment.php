<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class Investment extends Model
{
    use HasFactory;

    protected $fillable = [
        'investor_id',
        'import_id',
        'amount',
        'investment_date',
    ];

    public function investor(): BelongsTo
    {
        return $this->belongsTo(Investor::class);
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'investment_date' => 'immutable_date',
        ];
    }
}
