<?php

namespace App\Livewire\Accounts;

use App\Actions\Accounts\RecordAccountTransactionAction;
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

    public string|null $amount = null;

    public string $occurredAtLocal = '';

    public string|null $note = null;

    public function mount(Account $account): void
    {
        $this->accountId = $account->id;
        $this->occurredAtLocal = app(LocalDateTime::class)->nowForInput();
    }

    public function save(RecordAccountTransactionAction $action): void
    {
        $validated = $this->doValidation();

        try {
            $occurredAt = app(LocalDateTime::class)->toUtc($validated['occurredAtLocal']);
        } catch (Throwable) {
            $this->addError(name: 'occurredAtLocal', message: 'Enter a valid date and time.');

            return;
        }

        $account = Account::query()->findOrFail($this->accountId);
        $action->execute(
            account: $account,
            type: AccountTransactionType::from($validated['type']),
            amount: $validated['amount'],
            occurredAt: $occurredAt,
            note: $validated['note'],
        );

        $this->amount = null;
        $this->note = null;
        $this->occurredAtLocal = app(LocalDateTime::class)->nowForInput();
        $this->dispatch('notify', message: 'Balance transaction recorded.', variant: 'success');
    }

    /**
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->amount = sanitizeNumber(value: nullIfBlank(value: $this->amount));
        $this->note = $this->note === null ? null : nullIfBlank(value: $this->note);

        return $this->validate([
            'type' => [
                'required',
                Rule::enum(AccountTransactionType::class),
            ],
            'amount' => [
                'required',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'occurredAtLocal' => [
                'required',
                'string',
            ],
            'note' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);
    }

    public function render(): View
    {
        $account = Account::query()->findOrFail($this->accountId);

        return view(view: 'livewire.accounts.balance', data: [
            'account'      => $account,
            'transactions' => $account->transactions()->orderByDesc(column: (new AccountTransaction)->qualifyColumn(column: 'occurred_at'))->orderByDesc(column: (new AccountTransaction)->qualifyColumn(column: 'id'))->get(),
        ])->title('Account balance');
    }
}
