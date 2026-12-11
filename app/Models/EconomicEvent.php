<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Guarded('id')]
final class EconomicEvent extends Model
{
    /*
    |--------------------------------------------------------------------------
    | Accessors, Mutators & Casts
    |--------------------------------------------------------------------------
    */
    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime',
            'raw'          => 'array',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    #[Scope]
    public function BetweenUtc(Builder $query, CarbonImmutable $from, CarbonImmutable $to): void
    {
        $query->where($query->qualifyColumn('scheduled_at'), '>=', $from)->where($query->qualifyColumn('scheduled_at'), '<=', $to);
    }
}
