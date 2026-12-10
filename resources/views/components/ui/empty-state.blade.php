@props([
    'icon' => 'sparkles',
    'title',
    'description' => null,
])

<div class="flex flex-col items-center justify-center border border-dashed border-line bg-surface/40 px-6 py-14 text-center">
    <div class="flex size-12 items-center justify-center border border-brand/30 bg-brand/10 text-brand">
        <x-ui.icon :name="$icon" class="size-5" />
    </div>

    <h2 class="mt-5 text-base font-semibold tracking-[-0.02em] text-ink">{{ $title }}</h2>

    @if ($description)
        <p class="mt-2 max-w-md text-sm leading-6 text-muted">{{ $description }}</p>
    @endif

    @isset($action)
        <div class="mt-6">{{ $action }}</div>
    @endisset
</div>
