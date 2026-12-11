@props([
    'label' => null,
    'name' => null,
    'type' => 'text',
    'hint' => null,
    'error' => null,
    'prefix' => null,
    'suffix' => null,
    'optional' => false,
    'required' => false,
])

@php
    $id = $attributes->get('id') ?? ($name ? str_replace(['[', ']', '.'], ['-', '', '-'], $name) : null);
    $hasError = $error || ($name && isset($errors) && $errors->has($name));
    $errorMessage = $error ?: ($name && isset($errors) ? $errors->first($name) : null);
    $isPassword = $type === 'password';
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'space-y-1.5']) }} @if ($isPassword) x-data="{ revealed: false }" @endif>
    @if ($label)
        <div class="flex items-baseline justify-between gap-3">
            <label for="{{ $id }}" class="text-[11px] font-semibold uppercase tracking-[0.14em] text-muted">
                {{ $label }}@if ($required)<span class="ml-1 text-negative">*</span>@endif
            </label>
        </div>
    @endif

    <div class="relative">
        @if ($prefix)
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-xs text-muted">{{ $prefix }}</span>
        @endif

        <input
            @if ($id) id="{{ $id }}" @endif
            @if ($name) name="{{ $name }}" @endif
            type="{{ $type }}"
            @if ($attributes->get('inputmode') === 'decimal') data-number @endif
            @if ($required) required @endif
            @if ($isPassword) x-bind:type="revealed ? 'text' : 'password'" @endif
            wire:dirty.class="field-dirty"
            {{ $attributes->except(['class', 'id', 'name', 'type'])->merge([
                'class' => 'h-10 w-full rounded-[4px] border bg-canvas text-sm text-ink placeholder:text-muted transition-colors duration-150 focus:outline-none focus:ring-1 disabled:cursor-not-allowed disabled:opacity-50 '
                    .($prefix ? 'pl-9 ' : 'pl-3 ')
                    .($suffix || $isPassword ? 'pr-10 ' : 'pr-3 ')
                    .($hasError
                        ? 'border-negative/70 focus:border-negative focus:ring-negative/25'
                        : 'border-line focus:border-brand/70 focus:ring-brand/30'),
                'aria-invalid' => $hasError ? 'true' : 'false',
            ]) }}
        />

        @if ($suffix)
            <span class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-xs text-muted">{{ $suffix }}</span>
        @endif

        @if ($isPassword)
            <button
                type="button"
                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-muted transition-colors hover:text-ink"
                @click="revealed = !revealed"
                aria-label="Toggle password visibility"
            >
                <svg x-show="!revealed" class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>
                </svg>
                <svg x-show="revealed" x-cloak class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m3 3 18 18"/><path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/><path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3 4"/><path d="M6.2 6.2A16.8 16.8 0 0 0 2 12s3.5 7 10 7a10.5 10.5 0 0 0 4-.8"/>
                </svg>
            </button>
        @endif
    </div>

    @if ($hint && ! $hasError)
        <p class="text-[11px] leading-4 text-muted">{{ $hint }}</p>
    @endif

    @if ($errorMessage)
        <p class="text-[11px] leading-4 text-negative">{{ $errorMessage }}</p>
    @endif
</div>
