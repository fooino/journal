<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ImportStatus;
use App\Enums\TradeSource;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded('id')]
final class ImportBatch extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'source'         => TradeSource::class,
            'status'         => ImportStatus::class,
            'statement_from' => 'datetime',
            'statement_to'   => 'datetime',
            'imported_count' => 'integer',
            'updated_count'  => 'integer',
            'skipped_count'  => 'integer',
            'meta'           => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }

    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }
}
