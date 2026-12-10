<?php

declare(strict_types=1);

namespace App\Livewire\Trades;

use App\Enums\Direction;
use App\Enums\TradeStatus;
use App\Models\Account;
use App\Models\Symbol;
use App\Queries\Trades\TradeIndexQuery;
use App\Support\Timezone\LocalDateTime;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

#[Title('Trades')]
final class Index extends Component
{
    use WithPagination;

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'account', except: '')]
    public string $account = '';

    #[Url(as: 'symbol', except: '')]
    public string $symbol = '';

    #[Url(as: 'state', except: 'all')]
    public string $status = 'all';

    #[Url(as: 'side', except: 'all')]
    public string $direction = 'all';

    #[Url(as: 'from', except: '')]
    public string $from = '';

    #[Url(as: 'to', except: '')]
    public string $to = '';

    public int $perPage = 20;

    /**
     * Reset pagination whenever a filter changes.
     */
    public function updated(string $property): void
    {
        if (in_array($property, ['search', 'account', 'symbol', 'status', 'direction', 'from', 'to', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    /**
     * Clear every filter.
     */
    public function clearFilters(): void
    {
        $this->reset(['search', 'account', 'symbol', 'status', 'direction', 'from', 'to']);
        $this->resetPage();
    }

    /**
     * Render the filterable trade list.
     */
    public function render(): View
    {
        $localDateTime = app(LocalDateTime::class);
        $fromUtc = null;
        $toUtc = null;

        try {
            $fromUtc = $this->from === '' ? null : $localDateTime->toUtc(value: $this->from);
            $toUtc = $this->to === '' ? null : $localDateTime->toUtc(value: $this->to)->addDay();
        } catch (Throwable) {
            $fromUtc = null;
            $toUtc = null;
        }

        $trades = app(TradeIndexQuery::class)->paginate(
            accountId: $this->account === '' ? null : (int) $this->account,
            symbolId: $this->symbol === '' ? null : (int) $this->symbol,
            status: $this->status === 'all' ? null : TradeStatus::tryFrom($this->status),
            direction: $this->direction === 'all' ? null : Direction::tryFrom($this->direction),
            search: trim($this->search),
            fromUtc: $fromUtc instanceof CarbonImmutable ? $fromUtc : null,
            toUtc: $toUtc instanceof CarbonImmutable ? $toUtc : null,
            perPage: $this->perPage,
        );

        return view(view: 'livewire.trades.index', data: [
            'trades' => $trades,
            'accounts' => Account::query()->orderBy('name')->get(['id', 'name', 'currency']),
            'symbols' => Symbol::query()->orderBy('name')->get(['id', 'name']),
            'hasFilters' => $this->search !== '' || $this->account !== '' || $this->symbol !== '' || $this->status !== 'all' || $this->direction !== 'all' || $this->from !== '' || $this->to !== '',
        ])->title('Trades');
    }
}
