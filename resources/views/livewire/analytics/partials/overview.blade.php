@php
    $fmt = static fn (?string $value, int $precision = 2): string => $value === null ? '—' : number_format((float) $value, $precision);
@endphp

@if ($summary->totalTrades < 20)
    <x-ui.alert variant="warning">
        This view is based on {{ $summary->totalTrades }} closed {{ Illuminate\Support\Str::plural('trade', $summary->totalTrades) }}. Treat the percentages as a hypothesis until the sample grows to roughly 20–30 trades.
    </x-ui.alert>
@endif

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
    <x-ui.stat label="Net P&L" :value="$summary->currency.' '.$fmt($summary->netPnl)" :hint="$summary->wins.'W · '.$summary->losses.'L · '.$summary->breakevens.'BE'" :tone="$pnlTone" icon="chart" />
    <x-ui.stat label="Win rate" :value="$fmt($summary->winRate).'%'" :hint="$summary->totalTrades.' closed trades'" icon="target" />
    <x-ui.stat label="Average R" :value="$summary->avgR !== null ? (greaterThan($summary->avgR, 0) ? '+' : '').$fmt($summary->avgR).'R' : '—'" :hint="'Expectancy '.$fmt($summary->expectancy)" :tone="$summary->avgR !== null && greaterThan($summary->avgR, 0) ? 'positive' : ($summary->avgR !== null && lessThan($summary->avgR, 0) ? 'negative' : 'neutral')" icon="layers" />
    <x-ui.stat label="Profit factor" :value="$summary->profitFactor !== null ? $fmt($summary->profitFactor) : '∞'" :hint="'Payoff '.($fmt($summary->payoffRatio))" icon="shield" />
    <x-ui.stat label="Max drawdown" :value="$fmt($summary->maxDrawdown)" :hint="$fmt($summary->maxDrawdownPercent).'% of peak'" tone="negative" icon="arrow-down-right" />
    <x-ui.stat label="Ending balance" :value="$summary->currency.' '.$fmt($summary->endingBalance)" :hint="'From '.$fmt($summary->startingBalance)" icon="wallet" />
    <x-ui.stat label="Average hold" :value="$summary->avgHoldSeconds ? intdiv($summary->avgHoldSeconds, 3600).'h '.intdiv($summary->avgHoldSeconds % 3600, 60).'m' : '—'" hint="Across closed trades" icon="clock" />
    <x-ui.stat label="Avg MAE / MFE" :value="($fmt($summary->avgMaeR)).' / '.($fmt($summary->avgMfeR)).'R'" hint="Chart excursion in risk" icon="camera" />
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
                <tr class="border-b border-line text-[9px] uppercase tracking-[0.12em] text-muted">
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
                        $isImprovement = $delta !== null && ($metric->higherIsBetter ? greaterThan($delta, 0) : lessThan($delta, 0));
                        $isRegression = $delta !== null && ($metric->higherIsBetter ? lessThan($delta, 0) : greaterThan($delta, 0));
                    @endphp
                    <tr>
                        <td class="px-5 py-2.5 text-muted">{{ $metric->label }}</td>
                        <td class="tabular px-3 py-2.5 text-right font-medium text-ink">{{ $metric->current }}</td>
                        <td class="tabular px-3 py-2.5 text-right text-muted">{{ $metric->baseline }}</td>
                        <td class="tabular px-5 py-2.5 text-right font-medium {{ $isImprovement ? 'text-positive' : ($isRegression ? 'text-negative' : 'text-muted') }}">
                            @if ($delta === null)
                                —
                            @else
                                {{ greaterThan($delta, 0) ? '+' : '' }}{{ $fmt($delta, 1) }}%
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>

@if ($selectedAccount && $guardrailChart)
    <section class="border border-brand/25 bg-brand/5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-brand/20 px-5 py-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Prop guardrails</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">{{ $selectedAccount->name }} · current balance vs limits</h2>
            </div>
            <div class="flex flex-wrap gap-3 text-right text-[10px]">
                <div><p class="text-muted">Current</p><p class="tabular text-ink">USD {{ $fmt($selectedAccount->current_balance) }}</p></div>
                <div><p class="text-muted">Max floor</p><p class="tabular text-negative">{{ $fmt($selectedAccount->maxDrawdownFloor()) }}</p></div>
                <div><p class="text-muted">Daily floor</p><p class="tabular text-warning">{{ $fmt($selectedAccount->dailyDrawdownFloor()) }}</p></div>
                <div><p class="text-muted">Target</p><p class="tabular text-positive">{{ $fmt($selectedAccount->targetLevel()) }}</p></div>
            </div>
        </div>
        <div class="h-[300px] p-4">
            <canvas data-chart="{{ json_encode($guardrailChart) }}" data-chart-key="analytics-guardrails"></canvas>
        </div>
        <p class="border-t border-brand/15 px-5 py-3 text-[10px] text-muted">Daily floor appears after the hourly prop calculation has run for today.</p>
    </section>
@endif

<div class="grid gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)]">
    <section class="border border-line bg-surface">
        <div class="flex items-center justify-between border-b border-line px-5 py-4">
            <div>
                <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Equity</p>
                <h2 class="mt-1 text-base font-semibold tracking-[-0.02em] text-ink">The result curve</h2>
            </div>
            <span class="text-[10px] uppercase tracking-[0.12em] text-muted">{{ $summary->currency }}</span>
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
