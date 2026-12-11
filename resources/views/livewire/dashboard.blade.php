@php
    $summary = $report?->summary;
    $pnlTone = $summary !== null && greaterThan($summary->netPnl, 0) ? 'positive' : ($summary !== null && lessThan($summary->netPnl, 0) ? 'negative' : 'neutral');
@endphp

<div class="space-y-8">
    <x-ui.page-header
        title="Dashboard"
        eyebrow="Overview"
        description="A control room for {{ $selectedAccount?->label ?? 'the working account' }}: the decisions behind your results, not just the results themselves."
    >
        <x-slot:actions>
            <x-ui.button variant="secondary" :href="route('calendar.index')" icon="calendar">Calendar</x-ui.button>
            <x-ui.button variant="secondary" :href="Route::has('imports.create') ? route('imports.create') : '#'" icon="upload">Import statement</x-ui.button>
            <x-ui.button :href="route('trades.create')" icon="plus">New trade</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    @if ($accountCount === 0)
        <x-ui.empty-state
            icon="wallet"
            title="Add your first trading account"
            description="Balance, firm and account type are the foundation for risk percentages and the equity curve."
        >
            <x-slot:action>
                <x-ui.button :href="route('accounts.create')" icon="plus">Add account</x-ui.button>
            </x-slot:action>
        </x-ui.empty-state>
    @elseif ($summary === null || $summary->totalTrades === 0)
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Accounts" :value="$accountCount" hint="Active accounts" icon="wallet" />
            <x-ui.stat label="Logged trades" :value="$tradeCount" hint="All statuses" icon="trades" />
            <x-ui.stat label="Open positions" :value="$openTradeCount" hint="Currently live" icon="target" />
            <x-ui.stat label="Closed results" value="0" hint="Import or backfill to unlock reports" icon="chart" />
        </div>

        <x-ui.empty-state
            icon="chart"
            title="The analysis starts with a closed trade"
            description="Your account is ready. Log a trade, import last week's MT5 statement, or backfill a completed position."
        >
            <x-slot:action>
                <div class="flex flex-wrap justify-center gap-2">
                    <x-ui.button :href="route('trades.create')" icon="plus">Log a trade</x-ui.button>
                    @if (Route::has('imports.create'))
                        <x-ui.button :href="route('imports.create')" variant="secondary" icon="upload">Import statement</x-ui.button>
                    @endif
                </div>
            </x-slot:action>
        </x-ui.empty-state>
    @else
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat
                label="Net P&L"
                :value="$summary->currency.' '.number_format((float) $summary->netPnl, 2)"
                :hint="$summary->totalTrades.' closed trades'"
                :tone="$pnlTone"
                icon="chart"
            />
            <x-ui.stat label="Win rate" :value="number_format((float) $summary->winRate, 2).'%'" :hint="$summary->wins.' wins · '.$summary->losses.' losses'" icon="target" />
            <x-ui.stat label="Average R" :value="$summary->avgR !== null ? (greaterThan($summary->avgR, 0) ? '+' : '').number_format((float) $summary->avgR, 2).'R' : '—'" hint="Per closed trade" icon="layers" :tone="$summary->avgR !== null && greaterThan($summary->avgR, 0) ? 'positive' : ($summary->avgR !== null && lessThan($summary->avgR, 0) ? 'negative' : 'neutral')" />
            <x-ui.stat label="Profit factor" :value="$summary->profitFactor !== null ? number_format((float) $summary->profitFactor, 2) : '∞'" :hint="$summary->currency.' '.number_format((float) $summary->expectancy, 2).' expectancy'" icon="shield" />
        </div>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.5fr)_minmax(0,0.8fr)]">
            <section class="border border-line bg-surface">
                <div class="flex items-center justify-between gap-4 border-b border-line px-5 py-4">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Equity curve</p>
                        <p class="mt-1 text-[11px] text-muted">{{ $summary->currency }} {{ number_format((float) $summary->startingBalance, 2) }} → {{ number_format((float) $summary->endingBalance, 2) }}</p>
                    </div>
                    <x-ui.badge variant="negative">Max DD {{ number_format((float) $summary->maxDrawdownPercent, 2) }}%</x-ui.badge>
                </div>
                <div class="h-[300px] p-4">
                    <canvas data-chart="{{ json_encode($equityChart) }}" data-chart-key="dashboard-equity"></canvas>
                </div>
            </section>

            <section class="border border-line bg-surface">
                <div class="border-b border-line px-5 py-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Distribution</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">R multiples</h2>
                </div>
                <div class="h-[300px] p-4">
                    <canvas data-chart="{{ json_encode($rChart) }}" data-chart-key="dashboard-r"></canvas>
                </div>
            </section>
        </div>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)]">
            <section class="border border-line bg-surface">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">Recent activity</p>
                        <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Latest trades</h2>
                    </div>
                    <x-ui.button :href="route('trades.index')" variant="ghost" size="sm" icon="arrow-up-right">All trades</x-ui.button>
                </div>

                <div class="divide-y divide-line">
                    @foreach ($recentTrades as $trade)
                        @php($pnl = $trade->net_pnl)
                        <a href="{{ route('trades.show', $trade) }}" wire:navigate class="flex items-center gap-4 px-5 py-3.5 transition-colors hover:bg-raised/50">
                            <span class="flex size-8 shrink-0 items-center justify-center border border-line text-[10px] font-semibold text-muted">{{ Illuminate\Support\Str::substr($trade->symbol->name, 0, 2) }}</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <p class="truncate text-[12px] font-semibold text-ink">{{ $trade->symbol->name }}</p>
                                    <x-ui.badge :variant="$trade->direction === App\Enums\Direction::Buy ? 'positive' : 'negative'">{{ $trade->direction->label() }}</x-ui.badge>
                                </div>
                                <p class="mt-0.5 text-[10px] text-muted">{{ $trade->account->name }} · {{ $trade->account->client_id }} · {{ $trade->status->label() }}</p>
                            </div>
                            <div class="text-right">
                                <p class="tabular text-[12px] font-semibold {{ $pnl !== null && greaterThan($pnl, 0) ? 'text-positive' : ($pnl !== null && lessThan($pnl, 0) ? 'text-negative' : 'text-muted') }}">{{ $pnl !== null ? number_format((float) $pnl, 2) : '—' }}</p>
                                <p class="tabular text-[10px] text-muted">{{ $trade->r_multiple !== null ? number_format((float) $trade->r_multiple, 2).'R' : '—' }}</p>
                            </div>
                        </a>
                    @endforeach
                </div>
            </section>

            <section class="border border-line bg-surface">
                <div class="border-b border-line px-5 py-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-muted">Behavior</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Management snapshot</h2>
                </div>

                <div class="space-y-4 p-5">
                    @foreach ([
                        ['Stop moved', $report->management->stopMoved, $report->management->stopNotMoved],
                        ['Risk-free', $report->management->riskFree, $report->management->notRiskFree],
                        ['Partial exits', $report->management->partialExits, $report->management->noPartialExits],
                    ] as [$label, $with, $without])
                        <div class="border-b border-line pb-4 last:border-0 last:pb-0">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.12em] text-muted">{{ $label }}</p>
                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <div>
                                    <p class="text-[10px] text-muted">{{ $with->label }}</p>
                                    <p class="tabular mt-0.5 text-sm font-semibold {{ greaterThan($with->netPnl, 0) ? 'text-positive' : (lessThan($with->netPnl, 0) ? 'text-negative' : 'text-muted') }}">{{ number_format((float) $with->netPnl, 2) }}</p>
                                    <p class="text-[9px] text-muted">{{ $with->count }} trades · {{ $with->avgR !== null ? number_format((float) $with->avgR, 2).'R' : '—' }}</p>
                                </div>
                                <div>
                                    <p class="text-[10px] text-muted">{{ $without->label }}</p>
                                    <p class="tabular mt-0.5 text-sm font-semibold {{ greaterThan($without->netPnl, 0) ? 'text-positive' : (lessThan($without->netPnl, 0) ? 'text-negative' : 'text-muted') }}">{{ number_format((float) $without->netPnl, 2) }}</p>
                                    <p class="text-[9px] text-muted">{{ $without->count }} trades · {{ $without->avgR !== null ? number_format((float) $without->avgR, 2).'R' : '—' }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach

                    <x-ui.button :href="route('analytics.index')" variant="secondary" size="sm" class="w-full" icon="chart">Open analytics</x-ui.button>
                </div>
            </section>
        </div>
    @endif
</div>
