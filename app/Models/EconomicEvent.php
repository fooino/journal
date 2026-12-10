<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $source
 * @property string $external_id
 * @property string $title
 * @property string $currency
 * @property string $impact
 * @property CarbonImmutable $scheduled_at
 * @property string|null $actual
 * @property string|null $forecast
 * @property string|null $previous
 * @property string|null $unit
 * @property array<string, mixed>|null $raw
 */
#[Fillable([
    'source',
    'external_id',
    'title',
    'currency',
    'impact',
    'scheduled_at',
    'actual',
    'forecast',
    'previous',
    'unit',
    'raw',
])]
final class EconomicEvent extends Model
{
    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    /**
     * Limit a query to a UTC time window.
     *
     * @param  Builder<EconomicEvent>  $query
     */
    public function scopeBetweenUtc(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where('scheduled_at', '>=', $from)->where('scheduled_at', '<=', $to);
    }
}
