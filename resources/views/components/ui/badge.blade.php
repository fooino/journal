@props(['variant' => 'neutral'])

@php
    $variants = [
        'neutral' => 'border-line bg-raised text-muted',
        'brand' => 'border-brand/35 bg-brand/10 text-brand',
        'positive' => 'border-positive/30 bg-positive/10 text-positive',
        'negative' => 'border-negative/30 bg-negative/10 text-negative',
        'warning' => 'border-warning/30 bg-warning/10 text-warning',
        'info' => 'border-info/30 bg-info/10 text-info',
        'muted' => 'border-transparent bg-transparent text-faint',
    ];
@endphp

<span {{ $attributes->merge([
    'class' => 'inline-flex items-center gap-1 whitespace-nowrap border px-2 py-0.5 text-[10px] font-semibold uppercase tracking-[0.12em] '.($variants[$variant] ?? $variants['neutral']),
]) }}>
    {{ $slot }}
</span>
