<?php

namespace App\Livewire\Accounts;

use App\Actions\Accounts\SaveAccountAction;
use App\Domain\Data\AccountData;
use App\Enums\AccountType;
use App\Models\Account;
use App\Support\Accounts\SelectedAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Account')]
final class Form extends Component
{
    public int|null $accountId = null;

    public string|null $name = null;

    public string|null $firmName = null;

    public string|null $clientId = null;

    public string $type = 'demo';

    public string|null $balance = '10000';

    public string|null $dailyMaxDrawdownPercent = null;

    public string|null $maxDrawdownPercent = null;

    public string|null $targetPercent = null;

    public function mount(Account|null $account = null): void
    {
        if ($account === null) {
            return;
        }

        $this->accountId = $account->id;

        $this->name = nullIfBlank(value: $account->name);
        $this->firmName = nullIfBlank(value: $account->firm_name);
        $this->clientId = nullIfBlank(value: $account->client_id);

        $this->type = $account->type->value;
        $this->balance = nullIfBlank(value: $account->balance);

        $this->dailyMaxDrawdownPercent = nullIfBlankOrZero(value: $account->daily_max_drawdown_percent);
        $this->maxDrawdownPercent = nullIfBlankOrZero(value: $account->max_drawdown_percent);
        $this->targetPercent = nullIfBlankOrZero(value: $account->target_percent);
    }

    public function save(SaveAccountAction $saveAccount): void
    {
        $validated = $this->doValidation();

        $isFirstAccount = $this->accountId === null && Account::count() === 0;

        $account = $this->accountId === null ? null : Account::findOrFail($this->accountId);

        $account = $saveAccount->execute(
            data: new AccountData(
                name: $validated['name'],
                firmName: $validated['firmName'],
                clientId: $validated['clientId'],
                type: AccountType::from(value: $validated['type']),
                balance: $validated['balance'],
                dailyMaxDrawdownPercent: $validated['dailyMaxDrawdownPercent'],
                maxDrawdownPercent: $validated['maxDrawdownPercent'],
                targetPercent: $validated['targetPercent'],
            ),
            account: $account,
        );

        if ($isFirstAccount) {
            app(SelectedAccount::class)->set($account);
        }

        session()->flash('status', $this->accountId === null ? 'Account created.' : 'Account updated.');

        $this->redirect(url: route('accounts.index'), navigate: true);
    }

    public function render(): View
    {
        return view(
            view: 'livewire.accounts.form',
            data: [

                'accountTypes'   => AccountType::cases(),
                'isProp'         => AccountType::tryFrom(value: $this->type)?->isProp() ?? false,
                'requiresTarget' => AccountType::tryFrom(value: $this->type)?->requiresTarget() ?? false,

                'firmNames' => $this->firmNames(),
            ]
        )
            ->title($this->accountId === null ? 'New account' : 'Edit account');
    }

    private function firmNames(): array
    {
        $firmNames = Account::query()
            ->whereNotNull('firm_name')
            ->select('firm_name')
            ->withTrashed()
            ->distinct()
            ->orderBy('firm_name')
            ->pluck('firm_name')
            ->all();

        if ($this->firmName !== null && !in_array($this->firmName, $firmNames, true)) {
            $firmNames[] = $this->firmName;
        }

        return $firmNames;
    }

    private function doValidation(): array
    {
        $this->normalizeInputs();

        $accountType = AccountType::tryFrom(value: $this->type) ?? AccountType::Demo;

        return $this->validate(rules: [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'firmName' => [
                'nullable',
                'string',
                'max:255',
            ],
            'clientId' => [
                'required',
                'string',
                'max:255',
                Rule::unique(table: 'accounts', column: 'client_id')->ignore(id: $this->accountId, idColumn: 'id'),
            ],
            'type' => [
                'required',
                Rule::enum(AccountType::class),
            ],
            'balance' => [
                'required',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'dailyMaxDrawdownPercent' => [
                Rule::requiredIf($accountType->isProp()),
                'nullable',
                'numeric',
                'decimal:0,5',
                'gt:0',
                'lte:100',
            ],
            'maxDrawdownPercent' => [
                Rule::requiredIf($accountType->isProp()),
                'nullable',
                'numeric',
                'decimal:0,5',
                'gt:0',
                'lte:100',
            ],
            'targetPercent' => [
                Rule::requiredIf($accountType->requiresTarget()),
                'nullable',
                'numeric',
                'decimal:0,5',
                'gt:0',
                'lte:100',
            ],
        ]);
    }

    private function normalizeInputs(): void
    {
        $this->name = nullIfBlank(value: $this->name);
        $this->firmName = nullIfBlank(value: $this->firmName);
        $this->clientId = nullIfBlank(value: $this->clientId);
        $this->balance = sanitizeNumber(value: nullIfBlank(value: $this->balance));

        $this->dailyMaxDrawdownPercent = sanitizeNumber(value: nullIfBlankOrZero(value: $this->dailyMaxDrawdownPercent));
        $this->maxDrawdownPercent = sanitizeNumber(value: nullIfBlankOrZero(value: $this->maxDrawdownPercent));
        $this->targetPercent = sanitizeNumber(value: nullIfBlankOrZero(value: $this->targetPercent));
    }
}
