<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class Import extends Model
{
    use HasFactory;
    use HasUlids;

    protected $fillable = [
        'original_filename',
        'path',
        'status',
        'rows_total',
        'rows_imported',
        'rows_rejected',
        'started_at',
        'finished_at',
    ];

    protected $attributes = [
        'status' => ImportStatus::Pending->value,
        'rows_total' => 0,
        'rows_imported' => 0,
        'rows_rejected' => 0,
    ];

    public function investments(): HasMany
    {
        return $this->hasMany(Investment::class);
    }

    public function errors(): HasMany
    {
        return $this->hasMany(ImportError::class);
    }

    protected function casts(): array
    {
        return [
            'status' => ImportStatus::class,
            'rows_total' => 'integer',
            'rows_imported' => 'integer',
            'rows_rejected' => 'integer',
            'started_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
        ];
    }
}
