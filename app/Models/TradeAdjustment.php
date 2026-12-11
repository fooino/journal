<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Enums\AdjustmentType;
use App\Support\Timezone\HasLocalizedTimestamps;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
final class TradeAdjustment extends Model
{
    use HasFactory,
        HasLocalizedTimestamps;

    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'type'        => AdjustmentType::class,
            'occurred_at' => 'datetime',
            'from_price'  => AsDecimal::class,
            'to_price'    => AsDecimal::class,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trade(): BelongsTo
    {
        return $this->belongsTo(related: Trade::class);
    }

    protected function occurredAtLocal(): Attribute
    {
        return Attribute::get(fn(): string => $this->toLocalTime(value: $this->occurred_at) ?? '—');
    }

    protected function occurredAtTz(): Attribute
    {
        return Attribute::get(fn(): string => $this->toCalendarLocal(value: $this->occurred_at) ?? '—');
    }

    protected function occurredAtIso(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toUtcIso(value: $this->occurred_at));
    }
}
