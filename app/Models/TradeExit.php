<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Domain\ValueObjects\Decimal;
use App\Support\Timezone\HasLocalizedTimestamps;
use Carbon\CarbonImmutable;
use Database\Factories\TradeExitFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $trade_id
 * @property CarbonImmutable $exited_at
 * @property Decimal $price
 * @property Decimal $lot_size
 * @property string|null $note
 * @property-read string $exited_at_local
 * @property-read string $exited_at_tz
 */
#[Fillable(['trade_id', 'exited_at', 'price', 'lot_size', 'note'])]
final class TradeExit extends Model
{
    /** @use HasFactory<TradeExitFactory> */
    use HasFactory, HasLocalizedTimestamps;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'exited_at' => 'datetime',
            'price' => AsDecimal::class,
            'lot_size' => AsDecimal::class,
        ];
    }

    /**
     * The position this exit belongs to.
     *
     * @return BelongsTo<Trade, $this>
     */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    /**
     * Local Gregorian exit timestamp.
     */
    /**
     * @return Attribute<string, never>
     */
    protected function exitedAtLocal(): Attribute
    {
        return Attribute::get(fn (): string => $this->toLocalTime(value: $this->exited_at) ?? '—');
    }

    /**
     * Local calendar-aware exit timestamp.
     */
    /**
     * @return Attribute<string, never>
     */
    protected function exitedAtTz(): Attribute
    {
        return Attribute::get(fn (): string => $this->toCalendarLocal(value: $this->exited_at) ?? '—');
    }

    /**
     * UTC ISO exit timestamp for browser formatting.
     */
    /**
     * @return Attribute<string|null, never>
     */
    protected function exitedAtIso(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->toUtcIso(value: $this->exited_at));
    }
}
