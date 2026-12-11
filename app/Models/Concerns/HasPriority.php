<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

trait HasPriority
{
    /**
     * Sort high-priority records first, then oldest records.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    public function orderedByPriority(Builder $query): void
    {
        $query
            ->orderByDesc(column: $this->qualifyColumn(column: 'priority'))
            ->orderBy(column: $this->qualifyColumn(column: 'id'));
    }
}
