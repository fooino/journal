@props([
    'label' => null,
    'name' => null,
    'hint' => null,
    'error' => null,
])

@php
    $id = $attributes->get('id') ?? ($name ? str_replace(['[', ']', '.'], ['-', '', '-'], $name) : null);
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?: ($name && isset($errors) ? $errors->first($name) : null);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <label for="{{ $id }}" class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $label }}</label>
    @endif

    <div class="relative">
        <select
            @if ($id) id="{{ $id }}" @endif
            @if ($name) name="{{ $name }}" @endif
            {{ $attributes->except(['class', 'id', 'name'])->merge([
                'class' => 'h-10 w-full appearance-none rounded-[4px] border bg-canvas pl-3 pr-9 text-sm text-ink transition-colors duration-150 focus:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:opacity-50 '
                    .($hasError
                        ? 'border-negative/70 focus:border-negative focus:ring-negative/25'
                        : 'border-line focus:border-brand/70 focus:ring-brand/30'),
            ]) }}
        >
            {{ $slot }}
        </select>
        <x-ui.icon name="chevron-down" class="pointer-events-none absolute right-3 top-1/2 size-4 -translate-y-1/2 text-faint" />
    </div>

    @if ($hint && ! $hasError)
        <p class="text-[11px] leading-4 text-faint">{{ $hint }}</p>
    @endif

    @if ($errorMessage)
        <p class="text-[11px] leading-4 text-negative">{{ $errorMessage }}</p>
    @endif
</div>
