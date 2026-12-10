<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @property int $id
 * @property string $name
 * @property string|null $color
 * @property bool $is_active
 * @property-read Pivot $pivot
 */
#[Fillable(['name', 'color', 'is_active'])]
final class Emotion extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Trades carrying this emotion.
     *
     * @return BelongsToMany<Trade, $this, TradeEmotion>
     */
    public function trades(): BelongsToMany
    {
        return $this->belongsToMany(related: Trade::class, table: 'trade_emotions')
            ->using(TradeEmotion::class)
            ->withPivot('phase')
            ->withTimestamps();
    }

    /**
     * Return the phase of the pivot row when loaded through a trade.
     */
    public function phase(): ?string
    {
        $pivot = $this->pivot;

        return $pivot instanceof TradeEmotion ? $pivot->phase : null;
    }
}
