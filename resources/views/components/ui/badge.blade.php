@props ([
    'variant' => 'neutral',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-secondary text-secondary-foreground border-border',
        'success' => 'bg-success-soft text-success border-success/25',
        'warning' => 'bg-warning-soft text-foreground border-warning/35',
        'danger' => 'bg-danger-soft text-danger border-danger/25',
        default => 'bg-muted text-muted-foreground border-border',
    };
@endphp

<span
    {{ $attributes->merge(['class' => "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium $variantClasses"]) }}
>
    {{ $slot }}
</span>
