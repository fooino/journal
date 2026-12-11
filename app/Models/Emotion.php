<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Guarded('id')]
final class Emotion extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function trades(): BelongsToMany
    {
        return $this->belongsToMany(related: Trade::class, table: 'trade_emotions')
            ->using(TradeEmotion::class)
            ->withPivot('phase')
            ->withTimestamps();
    }

    /*
    |--------------------------------------------------------------------------
    | Custom Functions
    |--------------------------------------------------------------------------
    */
    public function phase(): string|null
    {
        $pivot = $this->pivot;

        return $pivot instanceof TradeEmotion ? $pivot->phase : null;
    }
}
