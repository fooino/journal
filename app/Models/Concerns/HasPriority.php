<?php

declare(strict_types=1);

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
        $query->orderByDesc($this->qualifyColumn('priority'))->orderBy($this->qualifyColumn('id'));
    }
}
