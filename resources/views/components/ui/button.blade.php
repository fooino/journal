@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'icon' => null,
])

@php
    $base = 'inline-flex cursor-pointer select-none items-center justify-center gap-2 rounded-none border text-sm font-semibold tracking-[-0.01em] transition-all duration-150 disabled:pointer-events-none disabled:opacity-50';

    $variants = [
        'primary' => 'border-brand bg-brand text-white hover:border-brand-bright hover:bg-brand-bright active:translate-y-px glow-brand',
        'secondary' => 'border-line bg-raised text-ink hover:border-line-strong hover:bg-elevated active:translate-y-px',
        'ghost' => 'border-transparent bg-transparent text-muted hover:bg-raised hover:text-ink',
        'danger' => 'border-negative/40 bg-negative/10 text-negative hover:border-negative/70 hover:bg-negative/15',
        'subtle' => 'border-brand/30 bg-brand/10 text-brand hover:border-brand/60 hover:bg-brand/15',
    ];

    $sizes = [
        'sm' => 'h-8 px-3 text-xs',
        'md' => 'h-10 px-4',
        'lg' => 'h-11 px-5',
        'icon' => 'size-10 p-0',
        'icon-sm' => 'size-8 p-0',
        'icon-xs' => 'size-7 p-0',
    ];

    $classes = trim($base.' '.($variants[$variant] ?? $variants['primary']).' '.($sizes[$size] ?? $sizes['md']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-ui.icon :name="$icon" class="size-4 shrink-0" />
        @endif
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>
        @if ($icon)
            <x-ui.icon :name="$icon" class="size-4 shrink-0" />
        @endif
        {{ $slot }}
    </button>
@endif
