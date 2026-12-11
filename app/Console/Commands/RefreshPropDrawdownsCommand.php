<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\ValueObjects\Decimal;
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
                $query->whereNotNull($query->qualifyColumn('daily_max_drawdown_percent'))
                    ->orWhereNotNull($query->qualifyColumn('max_drawdown_percent'))
                    ->orWhereNotNull($query->qualifyColumn('target_percent'));
            })
            ->where(function ($query) use ($today): void {
                $query->whereNull($query->qualifyColumn('drawdowns_calculated_on'))
                    ->orWhereDate($query->qualifyColumn('drawdowns_calculated_on'), '<', $today->toDateString());
            })
            ->get();

        foreach ($accounts as $account) {
            $startBalance = $balanceService->balanceAt(account: $account, at: $today);
            $dailyAmount = $account->daily_max_drawdown_percent === null
                ? null
                : $startBalance->multiply($account->daily_max_drawdown_percent)->divide(Decimal::from(100));
            $maxAmount = $account->max_drawdown_percent === null
                ? null
                : $account->balance->multiply($account->max_drawdown_percent)->divide(Decimal::from(100));
            $targetAmount = $account->target_percent !== null
                ? $account->balance->multiply($account->target_percent)->divide(Decimal::from(100))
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
