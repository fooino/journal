<?php

declare(strict_types=1);

namespace App\Livewire\Accounts;

use App\Actions\Accounts\RecordAccountTransactionAction;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountTransactionType;
use App\Models\Account;
use App\Support\Timezone\LocalDateTime;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

#[Title('Account balance')]
final class Balance extends Component
{
    public int $accountId;

    public string $type = 'deposit';

    public string $amount = '';

    public string $occurredAtLocal = '';

    public string $note = '';

    public function mount(Account $account): void
    {
        $this->accountId = $account->id;
        $this->occurredAtLocal = app(LocalDateTime::class)->nowForInput();
    }

    public function save(RecordAccountTransactionAction $action): void
    {
        $validated = $this->validate([
            'type'            => ['required', Rule::enum(AccountTransactionType::class)],
            'amount'          => ['required', 'numeric', 'decimal:0,10', 'gt:0'],
            'occurredAtLocal' => ['required', 'string'],
            'note'            => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $amount = Decimal::from($validated['amount']);
            $occurredAt = app(LocalDateTime::class)->toUtc($validated['occurredAtLocal']);
        } catch (Throwable) {
            $this->addError(name: 'amount', message: 'Enter a valid amount and date.');

            return;
        }

        $account = Account::query()->findOrFail($this->accountId);
        $action->execute(
            account: $account,
            type: AccountTransactionType::from($validated['type']),
            amount: $amount,
            occurredAt: $occurredAt,
            note: trim((string) $this->note) ?: null,
        );

        $this->amount = '';
        $this->note = '';
        $this->occurredAtLocal = app(LocalDateTime::class)->nowForInput();
        $this->dispatch('notify', message: 'Balance transaction recorded.', variant: 'success');
    }

    public function render(): View
    {
        $account = Account::query()->findOrFail($this->accountId);

        return view(view: 'livewire.accounts.balance', data: [
            'account'      => $account,
            'transactions' => $account->transactions()->orderByDesc((new AccountTransaction)->qualifyColumn('occurred_at'))->orderByDesc((new AccountTransaction)->qualifyColumn('id'))->get(),
        ])->title('Account balance');
    }
}
