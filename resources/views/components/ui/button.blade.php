@props ([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
])

@php
    $baseClasses = 'inline-flex items-center justify-center gap-2 font-medium transition-colors rounded-md cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring disabled:opacity-50 disabled:pointer-events-none';

    $variantClasses = match ($variant) {
        'secondary' => 'bg-secondary text-secondary-foreground hover:bg-muted',
        'outline' => 'border border-border bg-surface text-foreground hover:bg-muted',
        'danger' => 'bg-danger text-danger-foreground hover:opacity-90',
        'ghost' => 'text-foreground hover:bg-muted',
        default => 'bg-primary text-primary-foreground hover:bg-primary-hover',
    };

    $sizeClasses = match ($size) {
        'sm' => 'min-h-9 px-3.5 py-1.5 text-sm',
        'lg' => 'min-h-12 px-6 py-3 text-base',
        default => 'min-h-11 px-4 py-2.5 text-sm',
    };

    $classes = trim("$baseClasses $variantClasses $sizeClasses");
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}> {{ $slot }} </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
