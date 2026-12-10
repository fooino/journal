<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Models\Account;
use App\Models\Trade;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Dashboard')]
final class Dashboard extends Component
{
    /**
     * Render the journal overview shell.
     */
    public function render(): View
    {
        return view(view: 'livewire.dashboard', data: [
            'accountCount' => Account::query()->where('is_archived', false)->count(),
            'tradeCount' => Trade::query()->count(),
            'openTradeCount' => Trade::query()->where('status', 'open')->count(),
        ]);
    }
}
