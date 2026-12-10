@if ($summary->totalTrades < 20)
    <x-ui.alert variant="warning">
        This view is based on {{ $summary->totalTrades }} closed {{ Illuminate\Support\Str::plural('trade', $summary->totalTrades) }}. Treat the percentages as a hypothesis until the sample grows to roughly 20–30 trades.
    </x-ui.alert>
@endif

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

<section class="border border-line bg-surface">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-5 py-4">
        <div>
            <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Against baseline</p>
            <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">Current period vs previous {{ $baseline->baselineDays }} days</h2>
        </div>
        @if ($baseline->lowSample)
            <x-ui.badge variant="warning">Low sample · {{ $baseline->current->totalTrades }} vs {{ $baseline->baseline->totalTrades }}</x-ui.badge>
        @else
            <x-ui.badge variant="neutral">{{ $baseline->current->totalTrades }} vs {{ $baseline->baseline->totalTrades }} trades</x-ui.badge>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="w-full min-w-[600px] border-collapse text-left text-[11px]">
            <thead>
                <tr class="border-b border-line text-[9px] uppercase tracking-[0.12em] text-faint">
                    <th class="px-5 py-2 font-medium">Metric</th>
                    <th class="px-3 py-2 text-right font-medium">Current</th>
                    <th class="px-3 py-2 text-right font-medium">Baseline</th>
                    <th class="px-5 py-2 text-right font-medium">Change</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($baseline->metrics as $metric)
                    @php
                        $delta = $metric->deltaPercent;
                        $isImprovement = $delta !== null && ($metric->higherIsBetter ? $delta->isPositive() : $delta->isNegative());
                        $isRegression = $delta !== null && ($metric->higherIsBetter ? $delta->isNegative() : $delta->isPositive());
                    @endphp
                    <tr>
                        <td class="px-5 py-2.5 text-muted">{{ $metric->label }}</td>
                        <td class="tabular px-3 py-2.5 text-right font-medium text-ink">{{ $metric->current }}</td>
                        <td class="tabular px-3 py-2.5 text-right text-muted">{{ $metric->baseline }}</td>
                        <td class="tabular px-5 py-2.5 text-right font-medium {{ $isImprovement ? 'text-positive' : ($isRegression ? 'text-negative' : 'text-faint') }}">
                            @if ($delta === null)
                                —
                            @else
                                {{ $delta->isPositive() ? '+' : '' }}{{ $delta->format(precision: 1) }}%
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if ($selectedAccount?->type->isProp() && $guardrailChart)
    <section class="border border-brand/25 bg-brand/5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-brand/20 px-5 py-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Prop guardrails</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">{{ $selectedAccount->name }} · current balance vs limits</h2>
            </div>
            <div class="flex flex-wrap gap-3 text-right text-[10px]">
                <div><p class="text-faint">Current</p><p class="tabular text-ink">USD {{ $selectedAccount->current_balance->format(precision: 2) }}</p></div>
                <div><p class="text-faint">Max floor</p><p class="tabular text-negative">{{ $selectedAccount->maxDrawdownFloor()?->format(precision: 2) ?? '—' }}</p></div>
                <div><p class="text-faint">Daily floor</p><p class="tabular text-warning">{{ $selectedAccount->dailyDrawdownFloor()?->format(precision: 2) ?? '—' }}</p></div>
                <div><p class="text-faint">Target</p><p class="tabular text-positive">{{ $selectedAccount->targetLevel()?->format(precision: 2) ?? '—' }}</p></div>
            </div>
        </div>
        <div class="h-[300px] p-4">
            <canvas data-chart="{{ json_encode($guardrailChart) }}" data-chart-key="analytics-guardrails"></canvas>
        </div>
        <p class="border-t border-brand/15 px-5 py-3 text-[10px] text-faint">Daily floor appears after the hourly prop calculation has run for today.</p>
    </section>
@endif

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
