<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait HasPriority
{
    /**
     * Sort high-priority records first, then oldest records.
     *
     * @param  Builder<static>  $query
     */
    public function scopeOrderedByPriority(Builder $query): void
    {
        $query->orderByDesc('priority')->orderBy('id');
    }
}
