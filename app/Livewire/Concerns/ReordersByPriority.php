<?php

namespace App\Livewire\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait ReordersByPriority
{
    abstract protected function priorityModel(): string;

    public function moveUp(int $recordId): void
    {
        if ($this->moveRelative(recordId: $recordId, direction: -1)) {
            $this->notifyOrderUpdated(recordId: $recordId);
        }
    }

    public function moveDown(int $recordId): void
    {
        if ($this->moveRelative(recordId: $recordId, direction: 1)) {
            $this->notifyOrderUpdated(recordId: $recordId);
        }
    }

    public function moveBefore(int $draggedId, int $targetId): void
    {
        if ($draggedId === $targetId) {
            return;
        }

        $model = $this->priorityModel();
        $ids = $model::query()->orderedByPriority()->pluck('id')->map(static fn($id): int => (int) $id)->all();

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
        $this->notifyOrderUpdated(recordId: $draggedId);
    }

    private function moveRelative(int $recordId, int $direction): bool
    {
        $model = $this->priorityModel();
        $records = $model::query()->orderedByPriority()->get(['id', 'priority']);
        $index = $records->search(static fn($record): bool => $record->id === $recordId);

        if ($index === false) {
            return false;
        }

        $target = $index + $direction;

        if (!$records->has($target)) {
            return false;
        }

        $current = $records[$index];
        $neighbor = $records[$target];

        if ($current->priority === $neighbor->priority) {
            $this->applyPriorities($records->pluck('id')->map(static fn($id): int => (int) $id)->all());

            return true;
        }

        DB::transaction(function () use ($model, $current, $neighbor): void {
            $model::query()->whereKey(id: $current->id)->update(['priority' => $neighbor->priority]);
            $model::query()->whereKey(id: $neighbor->id)->update(['priority' => $current->priority]);
        });

        return true;
    }

    private function notifyOrderUpdated(int $recordId): void
    {
        $model = $this->priorityModel();
        $record = $model::query()->find($recordId);
        $label = Str::lower(class_basename($model));
        $name = $record?->name ?? '#' . $recordId;

        $this->dispatch(
            event: 'notify',
            message: sprintf('The %s %s order updated.', $label, $name),
            variant: 'success',
        );
    }

    /**
     * @param  list<int>  $ids
     */
    private function applyPriorities(array $ids): void
    {
        $model = $this->priorityModel();
        $step = max(1, FOOINO_PRIORITY_STEP);
        $top = max((int) $model::query()->max('priority'), count($ids) * $step);

        DB::transaction(function () use ($model, $ids, $step, $top): void {
            foreach ($ids as $index => $id) {
                $model::query()->whereKey(id: $id)->update(['priority' => $top - ($index * $step)]);
            }
        });
    }
}
