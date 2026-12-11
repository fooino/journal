@php
    $exit = $report->exitEfficiency;
    $concentration = $report->concentration;
@endphp

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Management analysis" description="Does your intervention help or hurt?">
        <div class="space-y-4">
            @foreach ([
                ['Stop loss', $report->management->stopMoved, $report->management->stopNotMoved],
                ['Risk-free', $report->management->riskFree, $report->management->notRiskFree],
                ['Partial exits', $report->management->partialExits, $report->management->noPartialExits],
            ] as [$label, $with, $without])
                <div class="grid grid-cols-[86px_1fr] gap-3 border-b border-line pb-4 last:border-0 last:pb-0">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.1em] text-muted">{{ $label }}</p>
                    <div class="grid grid-cols-2 gap-3">
                        @foreach ([$with, $without] as $behavior)
                            <div>
                                <p class="truncate text-[10px] text-muted">{{ $behavior->label }}</p>
                                <p class="tabular mt-0.5 text-sm font-semibold {{ $behavior->netPnl->isPositive() ? 'text-positive' : ($behavior->netPnl->isNegative() ? 'text-negative' : 'text-muted') }}">{{ $behavior->netPnl->format(precision: 2) }}</p>
                                <p class="text-[9px] text-muted">{{ $behavior->count }} trades · {{ $behavior->avgR ? $behavior->avgR->format(precision: 2).'R avg' : '—' }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.card>

    <x-ui.card title="Exit efficiency" description="How much of the favorable excursion did you keep?">
        @if ($exit->hasData())
            <div class="grid grid-cols-3 gap-2 border-b border-line pb-4">
                <div>
                    <p class="text-[9px] uppercase tracking-[0.1em] text-muted">Average capture</p>
                    <p class="tabular mt-1 text-sm font-semibold text-brand">{{ $exit->averageCapturePercent?->format(precision: 1) ?? '—' }}%</p>
                </div>
                <div>
                    <p class="text-[9px] uppercase tracking-[0.1em] text-muted">Early exits</p>
                    <p class="tabular mt-1 text-sm font-semibold text-warning">{{ $exit->earlyExits }}</p>
                </div>
                <div>
                    <p class="text-[9px] uppercase tracking-[0.1em] text-muted">Left on table</p>
                    <p class="tabular mt-1 text-sm font-semibold text-muted">{{ $exit->totalLeftR?->format(precision: 2) ?? '—' }}R</p>
                </div>
            </div>
            <div class="mt-3 h-[260px]">
                <canvas data-chart="{{ json_encode($exitChart) }}" data-chart-key="analytics-exit"></canvas>
            </div>
            <p class="mt-2 text-[10px] leading-4 text-muted">Only trades with a manually recorded MFE are shown. MT5 imports do not include MFE/MAE.</p>
        @else
            <p class="py-8 text-center text-[11px] leading-5 text-muted">
                No MFE data yet. Enter MFE on a trade to see the exit-efficiency scatter.<br>
                MT5 imports do not provide MFE/MAE.
            </p>
        @endif
    </x-ui.card>
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Emotion before entry" description="Performance when this state was selected.">
        <x-ui.breakdown-table :rows="$report->breakdowns['emotion_before']" :currency="$summary->currency" />
    </x-ui.card>

    <x-ui.card title="Emotion after close" description="The state you finished in is data too.">
        <x-ui.breakdown-table :rows="$report->breakdowns['emotion_after']" :currency="$summary->currency" />
    </x-ui.card>
</div>

<x-ui.card title="Profit concentration" description="Am I profitable, or is one lucky trade carrying the result?">
    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <x-ui.stat label="Net without top 1" :value="$summary->currency.' '.$concentration->netWithoutTop1->format(precision: 2)" :hint="'Total '.$concentration->netPnl->format(precision: 2)" :tone="$concentration->netWithoutTop1->isNegative() ? 'negative' : 'positive'" icon="chart" />
        <x-ui.stat label="Net without top 3" :value="$summary->currency.' '.$concentration->netWithoutTop3->format(precision: 2)" :hint="'Top 5% share '.($concentration->topFivePercentShare?->format(precision: 1) ?? '—').'%'" icon="layers" />
        <x-ui.stat label="Largest winner share" :value="$concentration->largestWinnerShare !== null ? $concentration->largestWinnerShare->format(precision: 1).'%' : '—'" :hint="$concentration->largestWinner->format(precision: 2).' '.$summary->currency" icon="target" />
        <x-ui.stat label="Trades for 50% / 80%" :value="($concentration->tradesFor50Percent ?? '—').' / '.($concentration->tradesFor80Percent ?? '—')" hint="Of gross profit" icon="more" />
    </div>

    <div class="mt-5 h-[280px]">
        <canvas data-chart="{{ json_encode($paretoChart) }}" data-chart-key="analytics-pareto"></canvas>
    </div>
    <p class="mt-2 text-[10px] leading-4 text-muted">Top 30 trades by net P&amp;L, with cumulative contribution. A high dependence on a few winners is a risk, not automatically a problem.</p>
</x-ui.card>
