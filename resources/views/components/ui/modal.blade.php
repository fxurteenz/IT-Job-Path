@props ([
    'id',
    'title',
    'closedby' => 'any',
    'maxWidth' => 'max-w-lg',
])

<dialog
    id="{{ $id }}"
    closedby="{{ $closedby }}"
    aria-labelledby="{{ $id }}-title"
    {{ $attributes->merge(['class' => "m-auto w-full {$maxWidth} rounded-xl border border-border bg-surface p-0 text-foreground shadow-xl"]) }}
>
    <div class="border-border flex items-center justify-between border-b px-6 py-4">
        <h1 id="{{ $id }}-title" class="text-foreground text-lg font-semibold">{{ $title }}</h1>

        <form method="dialog">
            <button
                type="submit"
                value="cancel"
                aria-label="ปิดหน้าต่าง"
                class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring inline-flex min-h-10 min-w-10 items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-2"
            >
                ✕
            </button>
        </form>
    </div>

    <div class="p-6">{{ $slot }}</div>

    @isset ($footer)
        <div
            class="border-border bg-muted/40 flex items-center justify-end gap-3 border-t px-6 py-4"
        >
            {{ $footer }}
        </div>
    @endisset
</dialog>
