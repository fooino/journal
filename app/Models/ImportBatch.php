<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ImportStatus;
use App\Enums\TradeSource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int|null $account_id
 * @property TradeSource $source
 * @property string $original_filename
 * @property ImportStatus $status
 * @property string|null $statement_timezone
 * @property CarbonImmutable|null $statement_from
 * @property CarbonImmutable|null $statement_to
 * @property int $imported_count
 * @property int $updated_count
 * @property int $skipped_count
 * @property string|null $error_message
 * @property array<string, mixed>|null $meta
 */
#[Fillable([
    'account_id',
    'source',
    'original_filename',
    'status',
    'statement_timezone',
    'statement_from',
    'statement_to',
    'imported_count',
    'updated_count',
    'skipped_count',
    'error_message',
    'meta',
])]
final class ImportBatch extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'source' => TradeSource::class,
            'status' => ImportStatus::class,
            'statement_from' => 'datetime',
            'statement_to' => 'datetime',
            'imported_count' => 'integer',
            'updated_count' => 'integer',
            'skipped_count' => 'integer',
            'meta' => 'array',
        ];
    }

    /**
     * The account this statement was imported into.
     *
     * @return BelongsTo<Account, $this>
     */
    public function account(): BelongsTo
    {
        return $this->belongsTo(related: Account::class);
    }

    /**
     * Trades created or updated by this import.
     *
     * @return HasMany<Trade, $this>
     */
    public function trades(): HasMany
    {
        return $this->hasMany(related: Trade::class);
    }
}
