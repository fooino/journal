<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\TradeClosed;
use App\Jobs\RecalculateAccountBalanceJob;

final readonly class RecalculateAccountBalanceListener
{
    public function handle(TradeClosed $event): void
    {
        RecalculateAccountBalanceJob::dispatch($event->trade->account_id);
    }
}
