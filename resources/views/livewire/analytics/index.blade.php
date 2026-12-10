@php
    $summary = $report->summary;
    $pnlTone = $summary->netPnl->isPositive() ? 'positive' : ($summary->netPnl->isNegative() ? 'negative' : 'neutral');
@endphp

<div class="space-y-7">
    <x-ui.page-header
        title="Analytics"
        eyebrow="Performance"
        description="Filter the story, then look for the process behind the result: symbols, setups, timing and trade management."
    >
        <x-slot:actions>
            <x-ui.button :href="route('trades.index')" variant="secondary" icon="trades">Trades</x-ui.button>
        </x-slot:actions>
    </x-ui.page-header>

    <section class="border border-line bg-surface">
        <div class="grid gap-3 p-4 md:grid-cols-2 xl:grid-cols-6">
            <select wire:model.live="account" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none">
                <option value="">All accounts</option>
                @foreach ($accounts as $accountOption)
                    <option value="{{ $accountOption->id }}">{{ $accountOption->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="symbol" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none">
                <option value="">All symbols</option>
                @foreach ($symbols as $symbolOption)
                    <option value="{{ $symbolOption->id }}">{{ $symbolOption->name }}</option>
                @endforeach
            </select>

            <select wire:model.live="tag" class="h-10 rounded-[4px] border border-line bg-canvas px-3 text-[12px] text-ink focus:border-brand/60 focus:outline-none">
                <option value="">All tags</option>
                @foreach ($tags as $tagOption)
                    <option value="{{ $tagOption->id }}">{{ $tagOption->name }}</option>
                @endforeach
            </select>

            <div class="flex items-center gap-2 md:col-span-2 xl:col-span-2">
                <input type="date" wire:model.live="from" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="From date" />
                <span class="text-faint">→</span>
                <input type="date" wire:model.live="to" class="h-10 min-w-0 flex-1 rounded-[4px] border border-line bg-canvas px-2 text-[11px] text-muted focus:border-brand/60 focus:outline-none" aria-label="To date" />
            </div>

            <div class="flex items-center justify-end">
                @if ($hasFilters)
                    <button type="button" wire:click="clearFilters" class="text-[10px] font-semibold uppercase tracking-[0.12em] text-brand hover:text-brand-bright">Clear filters</button>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line px-4 py-2.5 text-[10px] uppercase tracking-[0.12em] text-faint">
            <span>{{ $summary->totalTrades }} closed {{ Illuminate\Support\Str::plural('trade', $summary->totalTrades) }}</span>
            <span>{{ $report->management->totalTrades ? $summary->currency : '' }} {{ $summary->startingBalance->format(precision: 2) }} starting balance</span>
        </div>
    </section>

    @if ($summary->totalTrades === 0)
        <x-ui.empty-state
            icon="chart"
            title="No closed trades match this filter"
            description="Close a trade or adjust the date range, account, symbol or tag filters."
        />
    @else
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-ui.stat label="Net P&L" :value="$summary->currency.' '.$summary->netPnl->format(precision: 2)" :hint="$summary->wins.'W · '.$summary->losses.'L · '.$summary->breakevens.'BE'" :tone="$pnlTone" icon="chart" />
            <x-ui.stat label="Win rate" :value="$summary->winRate->format(precision: 2).'%'" :hint="$summary->totalTrades.' closed trades'" icon="target" />
            <x-ui.stat label="Average R" :value="$summary->avgR ? ($summary->avgR->isPositive() ? '+' : '').$summary->avgR->format(precision: 2).'R' : '—'" :hint="'Expectancy '.$summary->expectancy->format(precision: 2)" :tone="$summary->avgR?->isPositive() ? 'positive' : ($summary->avgR?->isNegative() ? 'negative' : 'neutral')" icon="layers" />
            <x-ui.stat label="Profit factor" :value="$summary->profitFactor?->format(precision: 2) ?? '∞'" :hint="'Payoff '.($summary->payoffRatio?->format(precision: 2) ?? '—')" icon="shield" />
            <x-ui.stat label="Max drawdown" :value="$summary->maxDrawdown->format(precision: 2)" :hint="$summary->maxDrawdownPercent->format(precision: 2).'% of peak'" tone="negative" icon="arrow-down-right" />
            <x-ui.stat label="Ending balance" :value="$summary->currency.' '.$summary->endingBalance->format(precision: 2)" :hint="'From '.$summary->startingBalance->format(precision: 2)" icon="wallet" />
            <x-ui.stat label="Average hold" :value="$summary->avgHoldSeconds ? intdiv($summary->avgHoldSeconds, 3600).'h '.intdiv($summary->avgHoldSeconds % 3600, 60).'m' : '—'" hint="Across closed trades" icon="clock" />
            <x-ui.stat label="Avg MAE / MFE" :value="($summary->avgMaeR?->format(precision: 2) ?? '—').' / '.($summary->avgMfeR?->format(precision: 2) ?? '—').'R'" hint="Chart excursion in risk" icon="camera" />
        </div>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)]">
            <section class="border border-line bg-surface">
                <div class="flex items-center justify-between border-b border-line px-5 py-4">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Equity</p>
                        <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">The result curve</h2>
                    </div>
                    <span class="text-[10px] uppercase tracking-[0.12em] text-faint">{{ $summary->currency }}</span>
                </div>
                <div class="h-[300px] p-4">
                    <canvas data-chart="{{ json_encode($equityChart) }}" data-chart-key="analytics-equity"></canvas>
                </div>
            </section>

            <section class="border border-line bg-surface">
                <div class="border-b border-line px-5 py-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Distribution</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">R multiples</h2>
                </div>
                <div class="h-[300px] p-4">
                    <canvas data-chart="{{ json_encode($rChart) }}" data-chart-key="analytics-r"></canvas>
                </div>
            </section>
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <section class="border border-line bg-surface">
                <div class="border-b border-line px-5 py-4">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Edge by instrument</p>
                    <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Net P&amp;L by symbol</h2>
                </div>
                <div class="h-[240px] p-4">
                    <canvas data-chart="{{ json_encode($symbolChart) }}" data-chart-key="analytics-symbols"></canvas>
                </div>
            </section>

            <x-ui.card title="Management analysis" description="Does your intervention help or hurt?">
                <div class="space-y-4">
                    @foreach ([
                        ['Stop loss', $report->management->stopMoved, $report->management->stopNotMoved],
                        ['Risk-free', $report->management->riskFree, $report->management->notRiskFree],
                        ['Partial exits', $report->management->partialExits, $report->management->noPartialExits],
                    ] as [$label, $with, $without])
                        <div class="grid grid-cols-[92px_1fr] gap-3 border-b border-line pb-4 last:border-0 last:pb-0">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-faint">{{ $label }}</p>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach ([$with, $without] as $behavior)
                                    <div>
                                        <p class="truncate text-[10px] text-muted">{{ $behavior->label }}</p>
                                        <p class="tabular mt-0.5 text-sm font-semibold {{ $behavior->netPnl->isPositive() ? 'text-positive' : ($behavior->netPnl->isNegative() ? 'text-negative' : 'text-muted') }}">{{ $behavior->netPnl->format(precision: 2) }}</p>
                                        <p class="text-[9px] text-faint">{{ $behavior->count }} trades · {{ $behavior->avgR ? $behavior->avgR->format(precision: 2).'R avg' : '—' }}</p>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-ui.card>
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <x-ui.card title="By symbol" description="Where the edge is concentrated.">
                <x-ui.breakdown-table :rows="$report->breakdowns['symbol']" :currency="$summary->currency" />
            </x-ui.card>

            <x-ui.card title="By tag" description="Setups, mistakes and behaviour.">
                <x-ui.breakdown-table :rows="$report->breakdowns['tag']" :currency="$summary->currency" />
            </x-ui.card>

            <x-ui.card title="By direction" description="Long versus short execution.">
                <x-ui.breakdown-table :rows="$report->breakdowns['direction']" :currency="$summary->currency" :limit="2" />
            </x-ui.card>

            <x-ui.card title="By close hour" description="Your local timezone.">
                <x-ui.breakdown-table :rows="$report->breakdowns['hour']" :currency="$summary->currency" :limit="8" />
            </x-ui.card>
        </div>
    @endif
</div>
