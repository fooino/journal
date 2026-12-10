<?php

declare(strict_types=1);

namespace App\Livewire\Accounts;

use App\Models\Account;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Accounts')]
final class Index extends Component
{
    public bool $showArchived = false;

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

    public function render(): View
    {
        return view(view: 'livewire.accounts.index', data: [
            'accounts' => Account::query()
                ->withCount('trades')
                ->when(! $this->showArchived, fn ($query) => $query->where('is_archived', false))
                ->orderedByPriority()
                ->get(),
        ]);
    }
}
