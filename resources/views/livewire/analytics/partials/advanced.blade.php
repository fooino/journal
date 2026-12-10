@php
    $advanced = $report->advanced;
    $mc = $report->monteCarlo;
@endphp

<div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
    <x-ui.stat label="Std dev (R)" :value="$advanced->standardDeviationR?->format(precision: 2) ?? '—'" hint="Dispersion of trade R" icon="chart" />
    <x-ui.stat label="Sortino" :value="$advanced->sortinoRatio?->format(precision: 2) ?? '—'" hint="Return vs downside volatility" icon="shield" />
    <x-ui.stat label="Sharpe" :value="$advanced->sharpeRatio?->format(precision: 2) ?? '—'" hint="Return vs total volatility" icon="layers" />
    <x-ui.stat label="Avg Updraw" :value="$advanced->averageUpdrawPercent !== null ? $advanced->averageUpdrawPercent->format(precision: 1).'%' : '—'" hint="How close price came to target" icon="target" />
    <x-ui.stat label="Avg Drawdown" :value="$advanced->averageDrawdownPercent !== null ? $advanced->averageDrawdownPercent->format(precision: 1).'%' : '—'" hint="How close price came to stop" icon="arrow-down-right" />
</div>

<div class="grid gap-5 xl:grid-cols-2">
    <x-ui.card title="Planned R:R quality" description="Required win rate versus the win rate you actually achieved in each planned R:R band.">
        @if ($advanced->rrrBuckets === [])
            <p class="py-6 text-center text-[11px] text-faint">No planned R:R data. Add a take profit to the plan.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full min-w-[520px] border-collapse text-left text-[11px]">
                    <thead>
                        <tr class="border-b border-line text-[9px] uppercase tracking-[0.12em] text-faint">
                            <th class="py-2 pr-3 font-medium">Plan R:R</th>
                            <th class="px-3 py-2 text-right font-medium">Trades</th>
                            <th class="px-3 py-2 text-right font-medium">Required win</th>
                            <th class="px-3 py-2 text-right font-medium">Actual win</th>
                            <th class="py-2 pl-3 text-right font-medium">Signal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-line">
                        @foreach ($advanced->rrrBuckets as $bucket)
                            <tr>
                                <td class="py-2.5 pr-3 text-ink">{{ $bucket->label }}</td>
                                <td class="tabular px-3 py-2.5 text-right text-muted">{{ $bucket->count }}</td>
                                <td class="tabular px-3 py-2.5 text-right text-muted">{{ $bucket->requiredWinRate->format(precision: 1) }}%</td>
                                <td class="tabular px-3 py-2.5 text-right font-medium text-ink">{{ $bucket->actualWinRate->format(precision: 1) }}%</td>
                                <td class="py-2.5 pl-3 text-right">
                                    <x-ui.badge :variant="$bucket->status === 'green' ? 'positive' : ($bucket->status === 'amber' ? 'warning' : 'negative')">
                                        {{ $bucket->status === 'green' ? 'Above' : ($bucket->status === 'amber' ? 'Borderline' : 'Below') }}
                                    </x-ui.badge>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-[10px] leading-4 text-faint">A heuristic, not a prediction: required win rate assumes a full −1R loss. The future position-score system can replace this with your own scoring model.</p>
        @endif
    </x-ui.card>

    <x-ui.card title="Monte Carlo" description="Resampled equity paths from your historical R multiples. Not a forecast.">
        @if ($mc->hasData())
            <div class="grid grid-cols-3 gap-2 border-b border-line pb-4">
                <div>
                    <p class="text-[9px] uppercase tracking-[0.1em] text-faint">Median final</p>
                    <p class="tabular mt-1 text-sm font-semibold text-brand">{{ $mc->medianFinalR?->format(precision: 1) }}R</p>
                </div>
                <div>
                    <p class="text-[9px] uppercase tracking-[0.1em] text-faint">95th DD</p>
                    <p class="tabular mt-1 text-sm font-semibold text-negative">{{ $mc->p95Drawdown?->format(precision: 1) }}R</p>
                </div>
                <div>
                    <p class="text-[9px] uppercase tracking-[0.1em] text-faint">Paths</p>
                    <p class="tabular mt-1 text-sm font-semibold text-muted">{{ $mc->paths }}</p>
                </div>
            </div>
            <div class="mt-3 h-[260px]">
                <canvas data-chart="{{ json_encode($monteCarloChart) }}" data-chart-key="analytics-montecarlo"></canvas>
            </div>
            <div class="mt-3 flex flex-wrap gap-1.5">
                @foreach ($mc->finalDistribution as $bucket)
                    <span class="border border-line px-2 py-1 text-[9px] text-faint">{{ $bucket->label }}: {{ $bucket->count }}</span>
                @endforeach
            </div>
            @if ($mc->lowSample)
                <p class="mt-3 text-[10px] leading-4 text-warning">Only {{ $mc->sampleSize }} R observations. The simulation is illustrative until the sample grows.</p>
            @endif
        @else
            <p class="py-8 text-center text-[11px] leading-5 text-faint">At least five closed trades with an R multiple are needed to run the simulation.</p>
        @endif
    </x-ui.card>
</div>

<p class="text-[10px] leading-4 text-faint">
    Standard deviation, Sortino and Sharpe are per-trade, not annualized. Updraw/Drawdown require MFE/MAE and a planned target/stop; imported MT5 trades usually lack those excursions until entered manually.
</p>
