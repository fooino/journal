<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Trade;
use Illuminate\Foundation\Events\Dispatchable;

final readonly class TradeClosed
{
    use Dispatchable;

    public function __construct(public Trade $trade) {}
}
