<?php

namespace App\Livewire\Accounts;

use App\Models\Account;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Accounts')]
final class Index extends Component
{
    public int|null $deletingId = null;

    public string $deletingName = '';

    public function moveUp(int $accountId): void
    {
        $this->moveRelative($accountId, -1);
    }

    public function moveDown(int $accountId): void
    {
        $this->moveRelative($accountId, 1);
    }

    public function moveBefore(int $draggedId, int $targetId): void
    {
        if ($draggedId === $targetId) {
            return;
        }

        $ids = Account::query()->orderedByPriority()->pluck('id')->map(static fn($id): int => (int) $id)->all();

        if (!in_array($draggedId, $ids, true) || !in_array($targetId, $ids, true)) {
            return;
        }

        $ids = array_values(array_filter($ids, static fn(int $id): bool => $id !== $draggedId));
        $targetIndex = array_search($targetId, $ids, true);

        if ($targetIndex === false) {
            return;
        }

        array_splice($ids, $targetIndex, 0, [$draggedId]);
        $this->applyPriorities($ids);
    }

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
        return view(
            view: 'livewire.accounts.index',
            data: [
                'accounts' => Account::query()
                    ->withCount('trades')
                    ->orderedByPriority()
                    ->get(),
            ]
        );
    }

    private function moveRelative(int $recordId, int $direction): void
    {
        $records = Account::query()->orderedByPriority()->get(['id', 'priority']);
        $index = $records->search(static fn(Account $record): bool => $record->id === $recordId);

        if ($index === false) {
            return;
        }

        $target = $index + $direction;

        if (!$records->has($target)) {
            return;
        }

        $current = $records[$index];
        $neighbor = $records[$target];

        if ($current->priority === $neighbor->priority) {
            $this->applyPriorities($records->pluck('id')->map(static fn($id): int => (int) $id)->all());

            return;
        }

        DB::transaction(function () use ($current, $neighbor): void {
            Account::query()->whereKey(id: $current->id)->update(['priority' => $neighbor->priority]);
            Account::query()->whereKey(id: $neighbor->id)->update(['priority' => $current->priority]);
        });
    }

    /**
     * @param  list<int>  $ids
     */
    private function applyPriorities(array $ids): void
    {
        $step = max(1, (int) config('app.priority_step', 100));
        $top = max((int) Account::query()->max('priority'), count($ids) * $step);

        DB::transaction(function () use ($ids, $step, $top): void {
            foreach ($ids as $index => $id) {
                Account::query()->whereKey(id: $id)->update(['priority' => $top - ($index * $step)]);
            }
        });
    }
}
