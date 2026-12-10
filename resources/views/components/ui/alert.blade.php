@props(['variant' => 'info'])

@php
    $variants = [
        'info' => 'border-info/25 bg-info/5 text-info',
        'success' => 'border-positive/25 bg-positive/5 text-positive',
        'danger' => 'border-negative/30 bg-negative/5 text-negative',
        'warning' => 'border-warning/25 bg-warning/5 text-warning',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'flex items-start gap-3 border px-4 py-3 text-sm leading-5 '.($variants[$variant] ?? $variants['info'])]) }} role="alert">
    <x-ui.icon :name="$variant === 'danger' ? 'alert-triangle' : 'shield'" class="mt-0.5 size-4 shrink-0" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
