@props ([
    'title' => 'IT-Job-Path — แพลตฟอร์มวิเคราะห์ทักษะและตำแหน่งงาน',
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
<body class="bg-background text-foreground flex min-h-screen flex-col antialiased">
    <a
        href="#main-content"
        class="focus:bg-primary focus:text-primary-foreground sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:px-4 focus:py-2 focus:text-sm focus:font-medium"
    >
        ข้ามไปยังเนื้อหาหลัก
    </a>

    <header class="border-border bg-surface/95 sticky top-0 z-30 border-b backdrop-blur">
        <div
            class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-8"
        >
            <a
                href="{{ route('home') }}"
                class="text-foreground flex items-center gap-2.5 text-lg font-bold tracking-tight"
            >
                <span
                    class="bg-primary text-primary-foreground inline-flex h-9 w-9 items-center justify-center rounded-lg text-sm font-bold"
                >
                    JP
                </span>
                <span>IT-Job-Path</span>
            </a>

            <nav aria-label="เมนูหลัก" class="hidden items-center gap-6 text-sm font-medium md:flex">
                <a
                    href="{{ route('public.job-roles') }}"
                    class="text-muted-foreground hover:text-foreground transition-colors"
                >
                    สำรวจทักษะตามสายอาชีพ
                </a>
                <a
                    href="{{ route('public.jobs') }}"
                    class="text-muted-foreground hover:text-foreground transition-colors"
                >
                    ค้นหาประกาศงาน
                </a>
            </nav>

            <div class="flex items-center gap-2.5">
                @auth
                    @if (auth()->user()->isAdmin())
                        <x-ui.button variant="outline" size="sm" :href="route('admin.dashboard')">
                            แดชบอร์ดผู้ดูแลระบบ
                        </x-ui.button>
                    @elseif (auth()->user()->isEmployer())
                        <x-ui.button
                            variant="outline"
                            size="sm"
                            :href="route('employer.dashboard')"
                        >
                            แดชบอร์ดผู้ประกอบการ
                        </x-ui.button>
                    @endif
                @else
                    <x-ui.button variant="ghost" size="sm" :href="route('login')">
                        เข้าสู่ระบบ
                    </x-ui.button>
                    <x-ui.button variant="primary" size="sm" :href="route('register.employer')">
                        สำหรับผู้ประกอบการ
                    </x-ui.button>
                @endauth
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1">{{ $slot }}</main>

    <footer class="border-border bg-surface border-t">
        <div
            class="text-muted-foreground mx-auto flex max-w-7xl flex-col items-center justify-between gap-3 px-4 py-6 text-xs sm:flex-row sm:px-6 lg:px-8"
        >
            <p>IT-Job-Path — ระบบรวบรวมประกาศงานและวิเคราะห์ทักษะตามสายอาชีพ</p>
            <p>สถาปัตยกรรม API-First (Laravel 13 + Alpine.js + Tailwind CSS v4)</p>
        </div>
    </footer>

    <x-ui.toast-region />
</body>
</html>
