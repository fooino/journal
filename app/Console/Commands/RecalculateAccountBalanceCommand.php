<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Actions\Accounts\RecalculateAccountBalanceAction;
use App\Models\Account;
use Illuminate\Console\Command;

final class RecalculateAccountBalanceCommand extends Command
{
    protected $signature = 'accounts:recalculate-balance';

    protected $description = 'Refresh the oldest stale account current balance';

    public function handle(RecalculateAccountBalanceAction $action): int
    {
        $account = Account::query()->orderBy((new Account)->qualifyColumn('updated_at'))->first();

        if ($account === null) {
            $this->info('No accounts to recalculate.');

            return self::SUCCESS;
        }

        $action->execute($account);
        $this->info(sprintf('Recalculated balance for %s.', $account->name));

        return self::SUCCESS;
    }
}
