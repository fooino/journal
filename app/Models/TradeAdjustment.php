<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AdjustmentType;
use App\Support\Timezone\HasLocalizedTimestamps;
use Carbon\CarbonImmutable;
use Database\Factories\TradeAdjustmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $trade_id
 * @property AdjustmentType $type
 * @property CarbonImmutable $occurred_at
 * @property Decimal|null $from_price
 * @property Decimal $to_price
 * @property string|null $note
 * @property-read string $occurred_at_local
 * @property-read string $occurred_at_tz
 */
#[Fillable(['trade_id', 'type', 'occurred_at', 'from_price', 'to_price', 'note'])]
final class TradeAdjustment extends Model
{
    /** @use HasFactory<TradeAdjustmentFactory> */
    use HasFactory, HasLocalizedTimestamps;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AdjustmentType::class,
            'occurred_at' => 'datetime',
            'from_price' => AsDecimal::class,
            'to_price' => AsDecimal::class,
        ];
    }

    /**
     * The position this adjustment belongs to.
     *
     * @return BelongsTo<Trade, $this>
     */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    /**
     * Local Gregorian adjustment timestamp.
     */
    /**
     * @return Attribute<string, never>
     */
    protected function occurredAtLocal(): Attribute
    {
        return Attribute::get(fn (): string => $this->toLocalTime(value: $this->occurred_at) ?? '—');
    }

    /**
     * Local calendar-aware adjustment timestamp.
     */
    /**
     * @return Attribute<string, never>
     */
    protected function occurredAtTz(): Attribute
    {
        return Attribute::get(fn (): string => $this->toCalendarLocal(value: $this->occurred_at) ?? '—');
    }

    /**
     * UTC ISO adjustment timestamp for browser formatting.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function occurredAtIso(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toUtcIso(value: $this->occurred_at));
    }
}
