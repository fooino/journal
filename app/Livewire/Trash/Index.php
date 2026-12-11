<?php

declare(strict_types=1);

namespace App\Livewire\Trash;

use App\Models\Account;
use App\Models\Symbol;
use App\Models\Tag;
use App\Models\Trade;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Trash')]
final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'type', except: 'accounts')]
    public string $type = 'accounts';

    /**
     * @var array<string, string>
     */
    public array $types = [
        'accounts' => 'Accounts',
        'trades'   => 'Trades',
        'symbols'  => 'Symbols',
        'tags'     => 'Tags',
    ];

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function restore(int $id): void
    {
        $record = match ($this->type) {
            'accounts' => Account::onlyTrashed()->find($id),
            'trades'   => Trade::onlyTrashed()->find($id),
            'symbols'  => Symbol::onlyTrashed()->find($id),
            'tags'     => Tag::onlyTrashed()->find($id),
            default    => null,
        };

        if ($record === null) {
            return;
        }

        $record->restore();
        $this->dispatch('notify', message: 'Item restored.', variant: 'success');
    }

    public function render(): View
    {
        $items = match ($this->type) {
            'trades' => Trade::onlyTrashed()
                ->with(['account' => fn($query) => $query->withTrashed(), 'symbol'])
                ->latest('deleted_at')
                ->paginate(perPage: 20),
            'symbols' => Symbol::onlyTrashed()->latest('deleted_at')->paginate(perPage: 20),
            'tags'    => Tag::onlyTrashed()->latest('deleted_at')->paginate(perPage: 20),
            default   => Account::onlyTrashed()->latest('deleted_at')->paginate(perPage: 20),
        };

        return view(view: 'livewire.trash.index', data: [
            'items' => $items,
        ])->title('Trash');
    }
}
