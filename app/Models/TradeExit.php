<?php

declare(strict_types=1);

namespace App\Models;

use App\Casts\AsDecimal;
use App\Support\Timezone\HasLocalizedTimestamps;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded('id')]
final class TradeExit extends Model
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
            'exited_at' => 'datetime',
            'price'     => AsDecimal::class,
            'lot_size'  => AsDecimal::class,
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

    protected function exitedAtLocal(): Attribute
    {
        return Attribute::get(fn(): string => $this->toLocalTime(value: $this->exited_at) ?? '—');
    }

    protected function exitedAtTz(): Attribute
    {
        return Attribute::get(fn(): string => $this->toCalendarLocal(value: $this->exited_at) ?? '—');
    }

    protected function exitedAtIso(): Attribute
    {
        return Attribute::get(fn(): string|null => $this->toUtcIso(value: $this->exited_at));
    }
}
