<?php

namespace App\Livewire\Symbols;

use App\Actions\Symbols\SaveSymbolAction;
use App\Domain\Data\SymbolData;
use App\Enums\SymbolType;
use App\Livewire\Concerns\ReordersByPriority;
use App\Models\Symbol;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

#[Title('Symbols')]
final class Index extends Component
{
    use ReordersByPriority,
        WithFileUploads;

    public bool $showForm = false;

    public int|null $editingId = null;

    public string|null $name = null;

    public string|null $displayName = null;

    public string|null $icon = null;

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
        $this->icon = nullIfBlank(value: $symbol->icon);
        $this->type = $symbol->type->value;
        $this->baseCurrency = $symbol->base_currency;
        $this->quoteCurrency = $symbol->quote_currency;
        $this->contractSize = $symbol->contract_size;
        $this->pointSize = $symbol->point_size;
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
        $wasCreating = $this->editingId === null;

        $symbol = $this->editingId === null ? null : Symbol::query()->findOrFail($this->editingId);

        app(SaveSymbolAction::class)->execute(
            data: new SymbolData(
                name: $validated['name'],
                displayName: $validated['displayName'],
                icon: $validated['icon'],
                type: SymbolType::from($validated['type']),
                baseCurrency: $validated['baseCurrency'],
                quoteCurrency: $validated['quoteCurrency'],
                contractSize: $validated['contractSize'],
                pointSize: $validated['pointSize'],
                isActive: $validated['isActive'],
            ),
            symbol: $symbol,
            logo: $this->logo,
        );

        $this->showForm = false;

        $this->resetForm();

        $this->dispatch(event: 'notify', message: $wasCreating ? 'Symbol added.' : 'Symbol updated.', variant: 'success');
    }

    protected function priorityModel(): string
    {
        return Symbol::class;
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
        $this->name = nullIfBlank(value: Str::upper((string) $this->name));
        $this->displayName = nullIfBlank(value: $this->displayName);
        $this->icon = nullIfBlank(value: $this->icon);
        $this->type = nullIfBlank(value: $this->type);
        $this->baseCurrency = nullIfBlank(value: Str::upper((string) $this->baseCurrency));
        $this->quoteCurrency = nullIfBlank(value: Str::upper((string) $this->quoteCurrency));
        $this->contractSize = sanitizeNumber(value: nullIfBlankOrZero(value: $this->contractSize));
        $this->pointSize = sanitizeNumber(value: nullIfBlankOrZero(value: $this->pointSize));

        return $this->validate(rules: [
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique(table: 'symbols', column: 'name')->ignore(id: $this->editingId),
            ],
            'displayName' => [
                'nullable',
                'string',
                'max:80',
            ],
            'icon' => [
                'nullable',
                'string',
                'max:40',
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
                'required',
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
        return view(
            view: 'livewire.symbols.index',
            data: [
                'symbolTypes' => SymbolType::cases(),
                'symbols'     => Symbol::query()
                    ->withCount('trades')
                    ->orderedByPriority()
                    ->get(),
            ]
        );
    }

    /**
     * Reset the form to its initial state.
     */
    private function resetForm(): void
    {
        $this->editingId = null;
        $this->name = null;
        $this->displayName = null;
        $this->icon = null;
        $this->type = SymbolType::Forex->value;
        $this->baseCurrency = null;
        $this->quoteCurrency = 'USD';
        $this->contractSize = '100000';
        $this->pointSize = '0.00001';
        $this->isActive = true;
        $this->logo = null;
    }
}
