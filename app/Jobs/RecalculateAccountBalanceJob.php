<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Actions\Accounts\RecalculateAccountBalanceAction;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class RecalculateAccountBalanceJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    public function __construct(public int $accountId)
    {
        $this->afterCommit = true;
    }

    public function handle(RecalculateAccountBalanceAction $action): void
    {
        $action->execute($this->accountId);
    }
}
