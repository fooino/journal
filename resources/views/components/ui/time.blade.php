@if ($iso === null)
    <span {{ $attributes->merge(['class' => 'text-faint']) }}>—</span>
@else
    <div
        x-data="{ open: false }"
        @keydown.escape.window="open = false"
        {{ $attributes->merge(['class' => 'relative inline-flex']) }}
    >
        <button
            type="button"
            @click="open = !open"
            class="tabular inline-flex items-center gap-1.5 text-left text-[12px] text-muted transition-colors hover:text-ink"
            aria-haspopup="dialog"
            :aria-expanded="open"
        >
            <time datetime="{{ $iso }}">{{ $label }}</time>
            <span class="size-1 bg-faint" aria-hidden="true"></span>
        </button>

        <div
            x-show="open"
            x-cloak
            x-transition.origin.top
            @click.outside="open = false"
            class="absolute top-full z-50 mt-2 w-64 border border-line bg-elevated p-3 shadow-2xl {{ $align === 'right' ? 'right-0' : 'left-0' }}"
            role="dialog"
        >
            <div class="mb-2 flex items-center justify-between gap-3 border-b border-line pb-2">
                <span class="text-[10px] font-semibold uppercase tracking-[0.16em] text-brand">Timestamp</span>
                <span class="text-[10px] uppercase tracking-[0.12em] text-faint">Click to close</span>
            </div>

            <dl class="space-y-2 text-[11px]">
                <div class="flex items-start justify-between gap-3">
                    <dt class="shrink-0 text-faint">UTC</dt>
                    <dd class="tabular text-right text-ink">{{ $utc }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="shrink-0 text-faint">{{ $timezone }}</dt>
                    <dd class="tabular text-right text-ink">{{ $local }}</dd>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <dt class="shrink-0 text-faint">Jalali</dt>
                    <dd class="tabular text-right text-ink">{{ $jalali }}</dd>
                </div>
            </dl>
        </div>
    </div>
@endif
