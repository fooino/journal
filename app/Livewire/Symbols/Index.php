<?php

declare(strict_types=1);

namespace App\Livewire\Symbols;

use App\Domain\Exceptions\InvalidDecimalException;
use App\Domain\ValueObjects\Decimal;
use App\Enums\SymbolType;
use App\Models\Symbol;
use Illuminate\Contracts\View\View;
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

    public ?int $editingId = null;

    public string $name = '';

    public string $displayName = '';

    public string $type = 'forex';

    public string $baseCurrency = '';

    public string $quoteCurrency = 'USD';

    public string $contractSize = '100000';

    public string $pointSize = '0.00001';

    public string $priority = '0';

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
        $this->displayName = $symbol->display_name ?? '';
        $this->type = $symbol->type->value;
        $this->baseCurrency = $symbol->base_currency;
        $this->quoteCurrency = $symbol->quote_currency;
        $this->contractSize = $symbol->contract_size->value();
        $this->pointSize = $symbol->point_size?->value() ?? '';
        $this->isActive = $symbol->is_active;
        $this->priority = (string) $symbol->priority;
        $this->logo = null;
        $this->showForm = true;
        $this->resetValidation();
    }

    /**
     * Persist the symbol currently being edited or created.
     */
    public function save(): void
    {
        $this->name = Str::upper(trim($this->name));
        $this->baseCurrency = Str::upper(trim($this->baseCurrency));
        $this->quoteCurrency = Str::upper(trim($this->quoteCurrency));

        try {
            $contractSize = Decimal::from(value: $this->contractSize);
            $pointSize = $this->pointSize === '' ? null : Decimal::from(value: $this->pointSize);
            $this->contractSize = $contractSize->value();
            $this->pointSize = $pointSize?->value() ?? '';
        } catch (InvalidDecimalException) {
            $this->addError(name: 'contractSize', message: 'Enter valid numeric contract and point sizes.');

            return;
        }

        $validated = $this->validate([
            'name'          => ['required', 'string', 'max:40', Rule::unique(table: 'symbols', column: 'name')->ignore($this->editingId)],
            'displayName'   => ['nullable', 'string', 'max:80'],
            'type'          => ['required', Rule::enum(SymbolType::class)],
            'baseCurrency'  => ['required', 'string', 'max:10'],
            'quoteCurrency' => ['required', 'string', 'max:10'],
            'contractSize'  => ['required', 'numeric', 'decimal:0,10', 'gt:0'],
            'pointSize'     => ['nullable', 'numeric', 'decimal:0,10', 'gt:0'],
            'logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'isActive'      => ['boolean'],
            'priority'      => ['required', 'integer', 'min:0'],
        ]);

        $attributes = [
            'name'           => $validated['name'],
            'display_name'   => $validated['displayName'] ?: null,
            'type'           => SymbolType::from($validated['type']),
            'base_currency'  => $validated['baseCurrency'],
            'quote_currency' => $validated['quoteCurrency'],
            'contract_size'  => $contractSize,
            'point_size'     => $pointSize,
            'is_active'      => $validated['isActive'],
            'priority'       => (int) $validated['priority'],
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

            Symbol::query()->create($attributes);
            $message = 'Symbol added.';
        }

        $this->showForm = false;
        $this->resetForm();
        $this->dispatch('notify', message: $message, variant: 'success');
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

    /**
     * Reset the form to its initial state.
     */
    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = '';
        $this->displayName = '';
        $this->type = SymbolType::Forex->value;
        $this->baseCurrency = '';
        $this->quoteCurrency = 'USD';
        $this->contractSize = '100000';
        $this->pointSize = '0.00001';
        $this->isActive = true;
        $this->priority = '0';
        $this->logo = null;
    }
}
