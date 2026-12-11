<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

final class TradeEmotion extends Pivot
{
    protected $table = 'trade_emotions';

    public $incrementing = false;

    public $timestamps = true;
}
