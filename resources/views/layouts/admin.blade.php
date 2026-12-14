@props ([
    'title' => 'จัดการระบบ — IT-Job-Path',
    'heading' => 'แดชบอร์ด',
    'portal' => 'admin',
])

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
<body class="bg-background text-foreground min-h-screen antialiased">
    <div class="flex min-h-screen flex-col lg:flex-row">
        <aside
            class="border-border bg-surface w-full border-b lg:w-64 lg:shrink-0 lg:border-r lg:border-b-0"
        >
            <div class="flex items-center justify-between px-6 py-4">
                <a
                    href="{{ route('home') }}"
                    class="text-foreground flex items-center gap-2.5 font-bold"
                >
                    <span
                        class="bg-primary text-primary-foreground inline-flex h-8 w-8 items-center justify-center rounded-lg text-xs font-bold"
                    >
                        JP
                    </span>
                    <span>IT-Job-Path</span>
                </a>
                <x-ui.badge variant="primary">
                    {{ $portal === 'employer' ? 'ผู้ประกอบการ' : 'ผู้ดูแลระบบ' }}
                </x-ui.badge>
            </div>

            <nav aria-label="เมนูแดชบอร์ด" class="flex flex-col gap-1 px-3 pb-4 text-sm font-medium">
                @if ($portal === 'employer')
                    <a
                        href="{{ route('employer.dashboard') }}"
                        class="text-foreground hover:bg-muted rounded-md px-3 py-2.5"
                    >
                        ภาพรวมและประกาศงาน
                    </a>
                @else
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="text-foreground hover:bg-muted rounded-md px-3 py-2.5"
                    >
                        ภาพรวมและการอนุมัติ
                    </a>
                @endif
            </nav>
        </aside>

        <div class="flex flex-1 flex-col">
            <header class="border-border bg-surface border-b px-6 py-4">
                <div class="flex items-center justify-between gap-4">
                    <h1 class="text-foreground text-lg font-semibold">{{ $heading }}</h1>
                    <x-ui.button variant="ghost" size="sm" :href="route('home')">
                        กลับหน้าสาธารณะ
                    </x-ui.button>
                </div>
            </header>

            <main id="main-content" class="flex-1 p-6">{{ $slot }}</main>
        </div>
    </div>

    <x-ui.toast-region />
</body>
</html>
