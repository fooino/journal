<?php

namespace App\Livewire\Symbols;

use App\Enums\SymbolType;
use App\Models\Symbol;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Symbols')]
final class Index extends Component
{
    use WithFileUploads;

    public bool $showForm = false;

    public int|null $editingId = null;

    public string|null $name = null;

    public string|null $displayName = null;

    public string $type = 'forex';

    public string|null $baseCurrency = null;

    public string $quoteCurrency = 'USD';

    public string|null $contractSize = '100000';

    public string|null $pointSize = '0.00001';

    public bool $isActive = true;

    /** @var TemporaryUploadedFile|null */
    public $logo = null;

    /**
     * Prepare a blank symbol form.
     */
    public function create(): void
    {
        $this->resetForm();
        $this->showForm = true;
    }

    /**
     * Load a symbol into the edit form.
     */
    public function edit(int $symbolId): void
    {
        $symbol = Symbol::query()->findOrFail($symbolId);

        $this->editingId = $symbol->id;
        $this->name = $symbol->name;
        $this->displayName = nullIfBlank(value: $symbol->display_name);
        $this->type = $symbol->type->value;
        $this->baseCurrency = $symbol->base_currency;
        $this->quoteCurrency = $symbol->quote_currency;
        $this->contractSize = $symbol->contract_size;
        $this->pointSize = nullIfBlank(value: $symbol->point_size);
        $this->isActive = $symbol->is_active;
        $this->logo = null;
        $this->showForm = true;
        $this->resetValidation();
    }

    /**
     * Persist the symbol currently being edited or created.
     */
    public function save(): void
    {
        $validated = $this->doValidation();

        $attributes = [
            'name'           => $validated['name'],
            'display_name'   => $validated['displayName'],
            'type'           => SymbolType::from($validated['type']),
            'base_currency'  => $validated['baseCurrency'],
            'quote_currency' => $validated['quoteCurrency'],
            'contract_size'  => $validated['contractSize'],
            'point_size'     => $validated['pointSize'],
            'is_active'      => $validated['isActive'],
        ];

        if ($this->editingId !== null) {
            $symbol = Symbol::query()->findOrFail($this->editingId);

            if ($this->logo !== null) {
                if ($symbol->logo_path !== null) {
                    Storage::disk(name: 'public')->delete(paths: $symbol->logo_path);
                }

                $attributes['logo_path'] = Storage::disk(name: 'public')->putFileAs(
                    path: 'symbols',
                    file: $this->logo,
                    name: Str::ulid()->toBase32() . '.' . ($this->logo->extension() ?: 'png'),
                );
            }

            $symbol->update($attributes);
            $message = 'Symbol updated.';
        } else {
            if ($this->logo !== null) {
                $attributes['logo_path'] = Storage::disk(name: 'public')->putFileAs(
                    path: 'symbols',
                    file: $this->logo,
                    name: Str::ulid()->toBase32() . '.' . ($this->logo->extension() ?: 'png'),
                );
            }

            $attributes['priority'] = (int) Symbol::query()->max('priority') + FOOINO_PRIORITY_STEP;
            Symbol::query()->create($attributes);
            $message = 'Symbol added.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', message: $message, variant: 'success');
    }

    public function moveUp(int $symbolId): void
    {
        $this->moveRelative($symbolId, -1);
    }

    public function moveDown(int $symbolId): void
    {
        $this->moveRelative($symbolId, 1);
    }

    public function moveBefore(int $draggedId, int $targetId): void
    {
        if ($draggedId === $targetId) {
            return;
        }

        $ids = Symbol::query()->orderedByPriority()->pluck('id')->map(static fn($id): int => (int) $id)->all();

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

    /**
     * Toggle whether the symbol is available for new trades.
     */
    public function toggleActive(int $symbolId): void
    {
        $symbol = Symbol::query()->findOrFail($symbolId);
        $symbol->update(['is_active' => !$symbol->is_active]);

        $this->dispatch(
            event: 'notify',
            message: $symbol->is_active ? 'Symbol activated.' : 'Symbol deactivated.',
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
     * @return array<string, mixed>
     */
    private function doValidation(): array
    {
        $this->name = Str::upper((string) nullIfBlank(value: $this->name));
        $this->displayName = $this->displayName === null ? null : nullIfBlank(value: $this->displayName);
        $this->baseCurrency = Str::upper((string) nullIfBlank(value: $this->baseCurrency));
        $this->quoteCurrency = Str::upper((string) nullIfBlank(value: $this->quoteCurrency));
        $this->contractSize = sanitizeNumber(value: nullIfBlank(value: $this->contractSize));
        $this->pointSize = sanitizeNumber(value: nullIfBlank(value: $this->pointSize));

        return $this->validate([
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique(table: 'symbols', column: 'name')->ignore($this->editingId),
            ],
            'displayName' => [
                'nullable',
                'string',
                'max:80',
            ],
            'type' => [
                'required',
                Rule::enum(SymbolType::class),
            ],
            'baseCurrency' => [
                'required',
                'string',
                'max:10',
            ],
            'quoteCurrency' => [
                'required',
                'string',
                'max:10',
            ],
            'contractSize' => [
                'required',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'pointSize' => [
                'nullable',
                'numeric',
                'decimal:0,10',
                'gt:0',
            ],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
            'isActive' => [
                'boolean',
            ],
        ]);
    }

    /**
     * Render the instrument library.
     */
    public function render(): View
    {
        return view(view: 'livewire.symbols.index', data: [
            'symbols' => Symbol::query()
                ->withCount('trades')
                ->orderedByPriority()
                ->get(),
        ]);
    }

    private function moveRelative(int $recordId, int $direction): void
    {
        $records = Symbol::query()->orderedByPriority()->get(['id', 'priority']);
        $index = $records->search(static fn(Symbol $record): bool => $record->id === $recordId);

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
            Symbol::query()->whereKey(id: $current->id)->update(['priority' => $neighbor->priority]);
            Symbol::query()->whereKey(id: $neighbor->id)->update(['priority' => $current->priority]);
        });
    }

    /**
     * @param  list<int>  $ids
     */
    private function applyPriorities(array $ids): void
    {
        $step = max(1, FOOINO_PRIORITY_STEP);
        $top = max((int) Symbol::query()->max('priority'), count($ids) * $step);

        DB::transaction(function () use ($ids, $step, $top): void {
            foreach ($ids as $index => $id) {
                Symbol::query()->whereKey(id: $id)->update(['priority' => $top - ($index * $step)]);
            }
        });
    }

    /**
     * Reset the form to its initial state.
     */
    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = null;
        $this->displayName = null;
        $this->type = SymbolType::Forex->value;
        $this->baseCurrency = null;
        $this->quoteCurrency = 'USD';
        $this->contractSize = '100000';
        $this->pointSize = '0.00001';
        $this->isActive = true;
        $this->logo = null;
    }
}
