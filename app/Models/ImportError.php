<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class ImportError extends Model
{
    use HasFactory;

    protected $fillable = [
        'import_id',
        'line',
        'external_id',
        'reason',
    ];

    public function import(): BelongsTo
    {
        return $this->belongsTo(Import::class);
    }

    protected function casts(): array
    {
        return [
            'line' => 'integer',
        ];
    }
}
