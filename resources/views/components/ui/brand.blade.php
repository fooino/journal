@props([
    'href' => null,
    'compact' => false,
])

@php($destination = $href ?? (Route::has('dashboard') ? route('dashboard') : url('/')))

<a href="{{ $destination }}" {{ $attributes->merge(['class' => 'group flex items-center gap-3']) }} wire:navigate>
    <span class="relative flex size-9 items-center justify-center overflow-hidden border border-brand/35 bg-[#070706] glow-brand-soft">
        <img src="{{ asset('logo/taursa-mark.png') }}" alt="" class="size-full object-contain mix-blend-screen" />
    </span>

    @unless ($compact)
        <span class="flex flex-col leading-none">
            <span class="text-[13px] font-bold uppercase tracking-[0.26em] text-ink">Taursa</span>
            <span class="mt-1 text-[9px] uppercase tracking-[0.14em] text-muted">Plan. Execute. Review.</span>
        </span>
    @endunless
</a>
