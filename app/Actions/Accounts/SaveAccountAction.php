<?php

declare(strict_types=1);

namespace App\Actions\Accounts;

use App\Domain\Data\AccountData;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Support\Facades\DB;

final readonly class SaveAccountAction
{
    public function execute(AccountData $data, ?Account $account = null): Account
    {
        return DB::transaction(function () use ($data, $account): Account {
            $isProp = $data->type->isProp();
            $balance = $data->balance;

            $attributes = [
                'name' => $data->name,
                'firm_name' => $data->firmName,
                'client_id' => $data->clientId,
                'type' => $data->type,
                'balance' => $balance,
                'priority' => $data->priority,
                'daily_max_drawdown_percent' => $isProp ? $data->dailyMaxDrawdownPercent : null,
                'max_drawdown_percent' => $isProp ? $data->maxDrawdownPercent : null,
                'target_percent' => $data->type === AccountType::PropDemo ? $data->targetPercent : null,
                'max_drawdown_amount' => $isProp && $data->maxDrawdownPercent !== null
                    ? $balance->multiply($data->maxDrawdownPercent)->divide(Decimal::from(100))
                    : null,
                'target_amount' => $data->type === AccountType::PropDemo && $data->targetPercent !== null
                    ? $balance->multiply($data->targetPercent)->divide(Decimal::from(100))
                    : null,
                'daily_max_drawdown_amount' => null,
                'daily_start_balance' => null,
                'drawdowns_calculated_on' => null,
            ];

            if ($account === null) {
                $attributes['current_balance'] = $balance;

                return Account::query()->create($attributes);
            }

            if (! $account->balance->equals($balance)) {
                $attributes['current_balance'] = $account->current_balance->add($balance->subtract($account->balance));
            }

            $account->update($attributes);

            return $account->refresh();
        });
    }
}
