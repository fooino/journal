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
    public ?int $deletingId = null;

    public string $deletingName = '';

    public function requestDelete(int $accountId): void
    {
        $account = Account::query()->findOrFail($accountId);
        $this->deletingId = $account->id;
        $this->deletingName = $account->name;
    }

    public function cancelDelete(): void
    {
        $this->deletingId = null;
        $this->deletingName = '';
    }

    public function deleteAccount(): void
    {
        if ($this->deletingId === null) {
            return;
        }

        $account = Account::query()->findOrFail($this->deletingId);
        $name = $account->name;
        $account->delete();

        $this->deletingId = null;
        $this->deletingName = '';
        $this->dispatch('notify', message: $name . ' moved to trash.', variant: 'success');
    }

    public function render(): View
    {
        return view(view: 'livewire.accounts.index', data: [
            'accounts' => Account::query()
                ->withCount('trades')
                ->orderedByPriority()
                ->get(),
        ]);
    }
}
