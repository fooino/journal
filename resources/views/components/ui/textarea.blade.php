@props([
    'label' => null,
    'name' => null,
    'hint' => null,
    'error' => null,
    'rows' => 4,
    'required' => false,
])

@php
    $id = $attributes->get('id') ?? ($name ? str_replace(['[', ']', '.'], ['-', '', '-'], $name) : null);
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?: ($name && isset($errors) ? $errors->first($name) : null);
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'space-y-1.5']) }}>
    @if ($label)
        <label for="{{ $id }}" class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">{{ $label }}@if ($required)<span class="ml-1 text-negative">*</span>@endif</label>
    @endif

    <textarea
        @if ($id) id="{{ $id }}" @endif
        @if ($name) name="{{ $name }}" @endif
        @if ($required) required @endif
        rows="{{ $rows }}"
        wire:dirty.class="field-dirty"
        {{ $attributes->except(['class', 'id', 'name', 'rows'])->merge([
            'class' => 'w-full resize-y rounded-[4px] border bg-canvas px-3 py-2.5 text-sm leading-6 text-ink placeholder:text-muted transition-colors duration-150 focus:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:opacity-50 '
                .($hasError
                    ? 'border-negative/70 focus:border-negative focus:ring-negative/25'
                    : 'border-line focus:border-brand/70 focus:ring-brand/30'),
        ]) }}
    >{{ $slot }}</textarea>

    @if ($hint && ! $hasError)
        <p class="text-[11px] leading-4 text-muted">{{ $hint }}</p>
    @endif

    @if ($errorMessage)
        <p class="text-[11px] leading-4 text-negative">{{ $errorMessage }}</p>
    @endif
</div>
