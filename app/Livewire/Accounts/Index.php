<?php

declare(strict_types=1);

namespace App\Livewire\Accounts;

use App\Domain\Exceptions\InvalidDecimalException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Accounts')]
final class Index extends Component
{
    public bool $showForm = false;

    public bool $showArchived = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $firmName = '';

    public string $type = 'demo';

    public string $currency = 'USD';

    public string $balance = '10000';

    /**
     * Prepare a blank account form.
     */
    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    /**
     * Load an account into the edit form.
     */
    public function edit(int $accountId): void
    {
        $account = Account::query()->findOrFail($accountId);

        $this->editingId = $account->id;
        $this->name = $account->name;
        $this->firmName = $account->firm_name ?? '';
        $this->type = $account->type->value;
        $this->currency = $account->currency;
        $this->balance = $account->balance->value();
        $this->showForm = true;
        $this->resetValidation();
    }

    /**
     * Persist the account currently being edited or created.
     */
    public function save(): void
    {
        $this->currency = Str::upper(trim($this->currency));

        try {
            $balance = Decimal::from(value: $this->balance);
            $this->balance = $balance->value();
        } catch (InvalidDecimalException) {
            $this->addError(name: 'balance', message: 'Enter a valid balance.');

            return;
        }

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'firmName' => ['nullable', 'string', 'max:120'],
            'type' => ['required', Rule::enum(AccountType::class)],
            'currency' => ['required', 'string', 'size:3'],
            'balance' => ['required', 'numeric', 'decimal:0,10', 'gt:0'],
        ]);

        $attributes = [
            'name' => $validated['name'],
            'firm_name' => $validated['firmName'] ?: null,
            'type' => AccountType::from($validated['type']),
            'currency' => $validated['currency'],
            'balance' => $balance,
        ];

        if ($this->editingId !== null) {
            Account::query()->findOrFail($this->editingId)->update($attributes);
            $message = 'Account updated.';
        } else {
            Account::query()->create([...$attributes, 'is_archived' => false]);
            $message = 'Account added.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', message: $message, variant: 'success');
    }

    /**
     * Toggle the archived state without deleting trading history.
     */
    public function toggleArchived(int $accountId): void
    {
        $account = Account::query()->findOrFail($accountId);
        $account->update(['is_archived' => ! $account->is_archived]);

        $this->dispatch(
            event: 'notify',
            message: $account->is_archived ? 'Account archived.' : 'Account restored.',
            variant: 'success',
        );
    }

    /**
     * Close the form without saving.
     */
    public function cancel(): void
    {
        $this->showForm = false;
        $this->resetForm();
        $this->resetValidation();
    }

    /**
     * Render the accounts library.
     */
    public function render(): View
    {
        return view(view: 'livewire.accounts.index', data: [
            'accounts' => Account::query()
                ->withCount('trades')
                ->when(! $this->showArchived, fn ($query) => $query->where('is_archived', false))
                ->orderBy('is_archived')
                ->orderBy('name')
                ->get(),
        ]);
    }

    /**
     * Reset the form to its initial state.
     */
    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->firmName = '';
        $this->type = AccountType::Demo->value;
        $this->currency = 'USD';
        $this->balance = '10000';
    }
}
