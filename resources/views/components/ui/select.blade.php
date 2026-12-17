@props ([
    'id',
    'name' => null,
    'label',
    'hint' => null,
    'error' => null,
    // Alpine expression (assignable) ที่เก็บข้อความ Error ของช่องนี้ เช่น "errors.job_role_id"
    'errorBind' => null,
    'required' => false,
])

@php
    $selectName = $name ?? $id;
    $hintId = $hint ? "{$id}-hint" : null;
    $errorId = "{$id}-error";
    $describedBy = collect([$hintId, $error || $errorBind ? $errorId : null])
        ->filter()
        ->implode(' ');
@endphp

{{-- ใส่ <option> หรือ <optgroup> ผ่าน slot (docs/fe/employer-job-postings.md ข้อ 4) --}}
<div class="flex flex-col gap-1.5">
    <label for="{{ $id }}" class="text-foreground text-sm font-medium">
        {{ $label }}
        @if ($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $selectName }}"
            @if ($required) required @endif
            @if ($error) aria-invalid="true" @endif
            @if ($errorBind)
                x-bind:aria-invalid="{{ $errorBind }} ? 'true' : null"
                x-on:change="{{ $errorBind }} = ''"
            @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{
                $attributes->merge([
                    'class' => 'min-h-12 w-full cursor-pointer appearance-none rounded-md border border-input bg-surface py-2.5 pr-10 pl-3.5 text-base text-foreground focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-ring user-invalid:border-danger aria-[invalid=true]:border-danger disabled:cursor-not-allowed disabled:bg-muted disabled:opacity-60',
                ])
            }}
        >
            {{ $slot }}
        </select>

        <x-ui.icon
            name="chevron-down"
            class="text-muted-foreground pointer-events-none absolute top-1/2 right-3 size-5 -translate-y-1/2"
        />
    </div>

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
