@props([
    'href' => null,
    'compact' => false,
])

@php($destination = $href ?? (Route::has('dashboard') ? route('dashboard') : url('/')))

<a href="{{ $destination }}" {{ $attributes->merge(['class' => 'group flex items-center gap-3']) }} wire:navigate>
    <span class="relative flex size-8 items-center justify-center border border-brand/70 bg-brand text-black glow-brand-soft">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M5 19V5h3.2L12 13.1 15.8 5H19v14h-2.6V9.8L12.6 18h-1.2L7.6 9.8V19H5Z" fill="currentColor"/>
            <path d="M3 22h18" stroke="currentColor" stroke-width="2"/>
        </svg>
    </span>

    @unless ($compact)
        <span class="flex flex-col leading-none">
            <span class="text-[13px] font-bold uppercase tracking-[0.26em] text-ink">Journal</span>
            <span class="mt-1 text-[9px] uppercase tracking-[0.18em] text-faint">Personal trading desk</span>
        </span>
    @endunless
</a>
