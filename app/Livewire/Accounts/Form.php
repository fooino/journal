<?php

declare(strict_types=1);

namespace App\Livewire\Accounts;

use App\Actions\Accounts\SaveAccountAction;
use App\Domain\Data\AccountData;
use App\Domain\Exceptions\InvalidDecimalException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountType;
use App\Models\Account;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Account')]
final class Form extends Component
{
    public ?int $accountId = null;

    public string $name = '';

    public string $firmName = '';

    public string $clientId = '';

    public string $type = 'demo';

    public string $balance = '10000';

    public string $priority = '0';

    public string $dailyMaxDrawdownPercent = '';

    public string $maxDrawdownPercent = '';

    public string $targetPercent = '';

    public function mount(?Account $account = null): void
    {
        if ($account === null) {
            return;
        }

        $this->accountId = $account->id;
        $this->name = $account->name;
        $this->firmName = $account->firm_name ?? '';
        $this->clientId = $account->client_id ?? '';
        $this->type = $account->type->value;
        $this->balance = $account->balance->value();
        $this->priority = (string) $account->priority;
        $this->dailyMaxDrawdownPercent = $account->daily_max_drawdown_percent?->value() ?? '';
        $this->maxDrawdownPercent = $account->max_drawdown_percent?->value() ?? '';
        $this->targetPercent = $account->target_percent?->value() ?? '';
    }

    public function save(SaveAccountAction $saveAccount): void
    {
        $accountType = AccountType::tryFrom($this->type) ?? AccountType::Demo;
        $rules = [
            'name'                    => ['required', 'string', 'max:120'],
            'firmName'                => ['nullable', 'string', 'max:120'],
            'clientId'                => ['required', 'string', 'max:40', Rule::unique(table: 'accounts', column: 'client_id')->ignore($this->accountId)],
            'type'                    => ['required', Rule::enum(AccountType::class)],
            'balance'                 => ['required', 'numeric', 'decimal:0,10', 'gt:0'],
            'priority'                => ['required', 'integer', 'min:0'],
            'dailyMaxDrawdownPercent' => [$accountType->isProp() ? 'required' : 'nullable', 'numeric', 'decimal:0,5', 'gt:0', 'lte:100'],
            'maxDrawdownPercent'      => [$accountType->isProp() ? 'required' : 'nullable', 'numeric', 'decimal:0,5', 'gt:0', 'lte:100'],
            'targetPercent'           => [$accountType->requiresTarget() ? 'required' : 'nullable', 'numeric', 'decimal:0,5', 'gt:0', 'lte:100'],
        ];

        $validated = $this->validate($rules);

        try {
            $balance = Decimal::from($validated['balance']);
            $daily = $this->decimalOrNull($this->dailyMaxDrawdownPercent);
            $max = $this->decimalOrNull($this->maxDrawdownPercent);
            $target = $this->decimalOrNull($this->targetPercent);
        } catch (InvalidDecimalException) {
            $this->addError(name: 'balance', message: 'Enter valid numeric values.');

            return;
        }

        $account = $this->accountId === null
            ? null
            : Account::query()->findOrFail($this->accountId);

        $account = $saveAccount->execute(
            data: new AccountData(
                name: trim($validated['name']),
                firmName: trim((string) ($validated['firmName'] ?? '')) ?: null,
                clientId: trim($validated['clientId']),
                type: $accountType,
                balance: $balance,
                priority: (int) $validated['priority'],
                dailyMaxDrawdownPercent: $daily,
                maxDrawdownPercent: $max,
                targetPercent: $target,
            ),
            account: $account,
        );

        app(SelectedAccount::class)->set($account);
        session()->flash('status', $this->accountId === null ? 'Account created.' : 'Account updated.');
        $this->redirect(route('accounts.index'), navigate: true);
    }

    public function render(): View
    {
        return view(view: 'livewire.accounts.form', data: [
            'isProp'         => AccountType::tryFrom($this->type)?->isProp() ?? false,
            'requiresTarget' => AccountType::tryFrom($this->type)?->requiresTarget() ?? false,
            'firmNames'      => Account::query()
                ->whereNotNull('firm_name')
                ->select('firm_name')
                ->groupBy('firm_name')
                ->orderBy('firm_name')
                ->pluck('firm_name')
                ->all(),
        ])->title($this->accountId === null ? 'New account' : 'Edit account');
    }

    private function decimalOrNull(string $value): ?Decimal
    {
        try {
            return $value === '' ? null : Decimal::from($value);
        } catch (Throwable) {
            return null;
        }
    }
}
