@props ([
    'title',
    'icon' => 'inbox',
])

@php
    // id ไม่ซ้ำสำหรับผูก aria-labelledby เมื่อมีหลายกล่องในหน้าเดียว
    $headingId = 'empty-state-' . \Illuminate\Support\Str::random(8);
@endphp

{{-- กล่องสถานะว่าง (empty) — ใช้ซ้ำได้ทุกหน้า; ใส่คำอธิบายใน slot หลัก และปุ่มใน slot "actions" --}}
<section
    aria-labelledby="{{ $headingId }}"
    {{ $attributes->merge(['class' => 'border-border bg-surface flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed px-6 py-16 text-center']) }}
>
    <span
        class="bg-muted text-muted-foreground inline-flex size-12 items-center justify-center rounded-full"
    >
        <x-ui.icon :name="$icon" class="size-6" />
    </span>
    <h2 id="{{ $headingId }}" class="text-foreground text-base font-semibold">{{ $title }}</h2>
    @if ($slot->isNotEmpty())
        <p class="text-muted-foreground max-w-md text-sm">{{ $slot }}</p>
    @endif

    @isset ($actions)
        <div class="mt-2 flex flex-wrap items-center justify-center gap-3">{{ $actions }}</div>
    @endisset
</section>
