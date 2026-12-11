@php
    $fmt = static fn (?string $value, int $precision = 2): string => $value === null ? '—' : number_format((float) $value, $precision);
@endphp

@props([
    'rows',
    'currency' => 'USD',
    'limit' => 8,
])

@php($visibleRows = array_slice($rows, 0, $limit))

@if ($visibleRows === [])
    <p class="py-6 text-center text-[11px] text-muted">No closed trades in this group yet.</p>
@else
    <div class="overflow-x-auto">
        <table class="w-full min-w-[520px] border-collapse text-left text-[11px]">
            <thead>
                <tr class="border-b border-line text-[9px] uppercase tracking-[0.12em] text-muted">
                    <th class="py-2 pr-3 font-medium">Group</th>
                    <th class="px-3 py-2 text-right font-medium">Trades</th>
                    <th class="px-3 py-2 text-right font-medium">Win</th>
                    <th class="px-3 py-2 text-right font-medium">Net</th>
                    <th class="px-3 py-2 text-right font-medium">Avg R</th>
                    <th class="py-2 pl-3 text-right font-medium">PF</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($visibleRows as $row)
                    <tr>
                        <td class="py-2.5 pr-3 font-medium text-ink">{{ $row->label }}</td>
                        <td class="tabular px-3 py-2.5 text-right text-muted">{{ $row->count }}</td>
                        <td class="tabular px-3 py-2.5 text-right text-muted">{{ $fmt($row->winRate, 1) }}%</td>
                        <td class="tabular px-3 py-2.5 text-right font-semibold {{ greaterThan($row->netPnl, 0) ? 'text-positive' : (lessThan($row->netPnl, 0) ? 'text-negative' : 'text-muted') }}">
                            {{ $fmt($row->netPnl) }}
                        </td>
                        <td class="tabular px-3 py-2.5 text-right {{ $row->avgR !== null && greaterThan($row->avgR, 0) ? 'text-positive' : ($row->avgR !== null && lessThan($row->avgR, 0) ? 'text-negative' : 'text-muted') }}">
                            {{ $row->avgR !== null ? (greaterThan($row->avgR, 0) ? '+' : '').$fmt($row->avgR) : '—' }}
                        </td>
                        <td class="tabular py-2.5 pl-3 text-right text-muted">{{ $fmt($row->profitFactor) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
