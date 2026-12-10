@props([
    'title' => null,
    'description' => null,
    'padding' => 'p-5',
])

<section {{ $attributes->merge(['class' => 'border border-line bg-surface']) }}>
    @if ($title)
        <header class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
            <div class="min-w-0">
                <h2 class="text-[13px] font-semibold tracking-[-0.01em] text-ink">{{ $title }}</h2>
                @if ($description)
                    <p class="mt-1 text-[11px] leading-4 text-faint">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div class="{{ $padding }}">{{ $slot }}</div>
</section>
