@props ([
    'title' => 'เข้าสู่ระบบ — IT-Job-Path',
    'heading' => 'เข้าสู่ระบบ',
    'subheading' => null,
    // ความกว้างกล่องเนื้อหา: 'md' (ฟอร์มสั้น เช่น Login) หรือ 'lg' (ฟอร์มยาว เช่น สมัครสมาชิก)
    'width' => 'md',
])

@php
    $widthClass = match ($width) {
        'lg' => 'max-w-xl',
        default => 'max-w-md',
    };
@endphp

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;500;600;700&display=swap"
        rel="stylesheet"
    />
    @vite (['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="bg-background text-foreground flex min-h-screen flex-col justify-center px-4 py-12 antialiased sm:px-6 lg:px-8"
>
    <div class="mx-auto w-full {{ $widthClass }}">
        <a
            href="{{ route('home') }}"
            class="text-foreground mx-auto flex w-fit items-center gap-2.5 text-xl font-bold"
        >
            <span
                class="bg-primary text-primary-foreground inline-flex h-9 w-9 items-center justify-center rounded-lg text-sm font-bold"
            >
                JP
            </span>
            <span>IT-Job-Path</span>
        </a>

        <div class="border-border bg-surface mt-6 rounded-xl border p-6 shadow-sm sm:p-8">
            <div class="mb-6">
                <h1 class="text-foreground text-xl font-semibold">{{ $heading }}</h1>
                @if ($subheading)
                    <p class="text-muted-foreground mt-1 text-sm">{{ $subheading }}</p>
                @endif
            </div>

            {{ $slot }}
        </div>
    </div>

    <x-ui.toast-region />
</body>
</html>
