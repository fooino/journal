@props([
    'href' => null,
    'compact' => false,
])

@php($destination = $href ?? (Route::has('dashboard') ? route('dashboard') : url('/')))

<a href="{{ $destination }}" {{ $attributes->merge(['class' => 'group flex items-center gap-3']) }} wire:navigate>
    <span class="relative flex size-8 items-center justify-center border border-brand/70 bg-brand text-black glow-brand-soft">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <path d="M7 5h10v2.6h-3.7V16a3.3 3.3 0 0 1-6.6 0v-1.6h2.7V16a.6.6 0 0 0 1.2 0V7.6H7V5Z" fill="currentColor"/>
            <path d="M4 21h16" stroke="currentColor" stroke-width="2"/>
        </svg>
    </span>

    @unless ($compact)
        <span class="flex flex-col leading-none">
            <span class="text-[13px] font-bold uppercase tracking-[0.26em] text-ink">Journal</span>
            <span class="mt-1 text-[9px] uppercase tracking-[0.18em] text-faint">Personal trading desk</span>
        </span>
    @endunless
</a>
