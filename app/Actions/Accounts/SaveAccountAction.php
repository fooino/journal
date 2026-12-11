<?php

declare(strict_types=1);

namespace App\Actions\Accounts;

use App\Domain\Data\AccountData;
use App\Domain\ValueObjects\Decimal;
use App\Models\Account;
use Illuminate\Support\Facades\DB;

final readonly class SaveAccountAction
{
    public function execute(AccountData $data, ?Account $account = null): Account
    {
        return DB::transaction(function () use ($data, $account): Account {
            $balance = $data->balance;

            $attributes = [
                'name'                       => $data->name,
                'firm_name'                  => $data->firmName,
                'client_id'                  => $data->clientId,
                'type'                       => $data->type,
                'balance'                    => $balance,
                'daily_max_drawdown_percent' => $data->dailyMaxDrawdownPercent,
                'max_drawdown_percent'       => $data->maxDrawdownPercent,
                'target_percent'             => $data->targetPercent,
                'max_drawdown_amount'        => $data->maxDrawdownPercent !== null
                    ? $balance->multiply($data->maxDrawdownPercent)->divide(Decimal::from(100))
                    : null,
                'target_amount' => $data->targetPercent !== null
                    ? $balance->multiply($data->targetPercent)->divide(Decimal::from(100))
                    : null,
                'daily_max_drawdown_amount' => null,
                'daily_start_balance'       => null,
                'drawdowns_calculated_on'   => null,
            ];

            if ($account === null) {
                $attributes['priority'] = (int) Account::query()->max('priority') + (int) config('app.priority_step', 100);
                $attributes['current_balance'] = $balance;

                return Account::query()->create($attributes);
            }

            if (!$account->balance->equals($balance)) {
                $attributes['current_balance'] = $account->current_balance->add($balance->subtract($account->balance));
            }

            $account->update($attributes);

            return $account->refresh();
        });
    }
}
