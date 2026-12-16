@props ([
    'id',
    'name' => null,
    'label',
    'hint' => null,
    'error' => null,
    // Alpine expression (assignable) ที่เก็บข้อความ Error ของช่องนี้ เช่น "errors.description"
    'errorBind' => null,
    'required' => false,
    'rows' => 4,
])

@php
    $inputName = $name ?? $id;
    $hintId = $hint ? "{$id}-hint" : null;
    $errorId = "{$id}-error";
    $describedBy = collect([$hintId, $error || $errorBind ? $errorId : null])
        ->filter()
        ->implode(' ');
@endphp

<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-foreground text-sm font-medium">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <textarea
        id="{{ $id }}"
        name="{{ $inputName }}"
        rows="{{ $rows }}"
        @if ($required) required @endif
        @if ($error) aria-invalid="true" @endif
        @if ($errorBind)
            x-bind:aria-invalid="{{ $errorBind }} ? 'true' : null"
            x-on:input="{{ $errorBind }} = ''"
        @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{
            $attributes->merge([
                'class' => 'w-full rounded-md border border-input bg-surface px-3.5 py-2.5 text-base text-foreground placeholder:text-muted-foreground focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring user-invalid:border-danger aria-[invalid=true]:border-danger disabled:bg-muted disabled:opacity-60',
            ])
        }}
    ></textarea>

    @if ($hint)
        <p id="{{ $hintId }}" class="text-muted-foreground text-xs">{{ $hint }}</p>
    @endif

    @if ($errorBind)
        <p
            id="{{ $errorId }}"
            role="alert"
            class="text-danger text-xs font-medium"
            x-show="{{ $errorBind }}"
            x-text="{{ $errorBind }}"
            x-cloak
        ></p>
    @elseif ($error)
        <p id="{{ $errorId }}" role="alert" class="text-danger text-xs font-medium">{{ $error }}</p>
    @endif
</div>
