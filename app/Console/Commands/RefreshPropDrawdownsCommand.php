<?php

namespace App\Console\Commands;

use App\Models\Account;
use App\Services\Accounts\AccountBalanceService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

final class RefreshPropDrawdownsCommand extends Command
{
    protected $signature = 'accounts:refresh-prop-drawdowns';

    protected $description = 'Calculate prop account drawdown amounts once per UTC day';

    public function handle(AccountBalanceService $balanceService): int
    {
        $today = CarbonImmutable::now()->utc()->startOfDay();
        $accounts = Account::query()
            ->where(function ($query): void {
                $query->whereNotNull(columns: $query->qualifyColumn(column: 'daily_max_drawdown_percent'))
                    ->orWhereNotNull(columns: $query->qualifyColumn(column: 'max_drawdown_percent'))
                    ->orWhereNotNull(columns: $query->qualifyColumn(column: 'target_percent'));
            })
            ->where(function ($query) use ($today): void {
                $query->whereNull(columns: $query->qualifyColumn(column: 'drawdowns_calculated_on'))
                    ->orWhereDate(column: $query->qualifyColumn(column: 'drawdowns_calculated_on'), operator: '<', value: $today->toDateString());
            })
            ->get();

        foreach ($accounts as $account) {
            $startBalance = $balanceService->balanceAt(account: $account, at: $today);
            $dailyAmount = $account->daily_max_drawdown_percent === null
                ? null
                : trimTrailingZeros(divide(multiply($startBalance, $account->daily_max_drawdown_percent), 100));
            $maxAmount = $account->max_drawdown_percent === null
                ? null
                : trimTrailingZeros(divide(multiply($account->balance, $account->max_drawdown_percent), 100));
            $targetAmount = $account->target_percent !== null
                ? trimTrailingZeros(divide(multiply($account->balance, $account->target_percent), 100))
                : null;

            $account->forceFill([
                'daily_start_balance'       => $startBalance,
                'daily_max_drawdown_amount' => $dailyAmount,
                'max_drawdown_amount'       => $maxAmount,
                'target_amount'             => $targetAmount,
                'drawdowns_calculated_on'   => $today->toDateString(),
            ])->saveQuietly();

            $this->info(sprintf('Calculated prop limits for %s.', $account->name));
        }

        if ($accounts->isEmpty()) {
            $this->info('No prop accounts need a daily calculation.');
        }

        return self::SUCCESS;
    }
}
