@props ([
    'variant' => 'neutral',
    // Alpine expression ที่คืนชื่อ variant แบบ dynamic เช่น "statusBadgeVariant(posting.status.value)"
    // (ใช้แทน variant เมื่อสีของป้ายขึ้นกับข้อมูลจาก API)
    'variantBind' => null,
])

@php
    $variantMap = [
        'primary' => 'bg-secondary text-secondary-foreground border-border',
        'success' => 'bg-success-soft text-success border-success/25',
        'warning' => 'bg-warning-soft text-foreground border-warning/35',
        'danger' => 'bg-danger-soft text-danger border-danger/25',
        'neutral' => 'bg-muted text-muted-foreground border-border',
    ];

    $baseClasses = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-xs font-medium';
    $variantClasses = $variantBind ? '' : $variantMap[$variant] ?? $variantMap['neutral'];
@endphp

<span
    @if ($variantBind)
        x-bind:class="{{ Js::from($variantMap) }}[{{ $variantBind }}] ?? {{ Js::from($variantMap['neutral']) }}"
    @endif
    {{ $attributes->merge(['class' => trim("$baseClasses $variantClasses")]) }}
>
    {{ $slot }}
</span>
