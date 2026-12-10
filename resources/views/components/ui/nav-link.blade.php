@props([
    'href',
    'icon',
    'active' => false,
    'badge' => null,
])

<a
    href="{{ $href }}"
    wire:navigate
    @class([
        'group relative flex h-9 items-center gap-3 border-l-2 px-3 text-[13px] font-medium transition-colors duration-150',
        'border-brand bg-brand/10 text-ink' => $active,
        'border-transparent text-muted hover:bg-raised hover:text-ink' => ! $active,
    ])
>
    <x-ui.icon :name="$icon" :class="$active ? 'size-4 shrink-0 text-brand' : 'size-4 shrink-0 text-faint group-hover:text-muted'" />

    <span class="truncate">{{ $slot }}</span>

    @if ($badge)
        <span class="ml-auto border border-line bg-canvas px-1.5 py-0.5 text-[9px] font-semibold uppercase tracking-[0.1em] text-faint">{{ $badge }}</span>
    @endif

    @if ($active)
        <span class="absolute -left-[2px] top-2 h-5 w-[2px] bg-brand"></span>
    @endif
</a>
