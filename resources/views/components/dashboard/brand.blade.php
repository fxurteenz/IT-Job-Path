@props ([
    'portalLabel',
])

<div {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3']) }}>
    <a href="{{ route('home') }}" class="text-foreground flex items-center gap-2.5 font-bold">
        <span
            class="bg-primary text-primary-foreground inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold"
        >
            JP
        </span>
        <span>IT-Job-Path</span>
    </a>
    <x-ui.badge variant="primary">{{ $portalLabel }}</x-ui.badge>
</div>
