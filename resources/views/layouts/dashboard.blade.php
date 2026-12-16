@props ([
    'title' => 'แดชบอร์ด — IT-Job-Path',
    'heading' => 'แดชบอร์ด',
    'portal' => 'employer',
])

@php
    $portalLabel = $portal === 'admin' ? 'ผู้ดูแลระบบ' : 'ผู้ประกอบการ';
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
<body class="bg-background text-foreground min-h-screen antialiased">
    <a
        href="#main-content"
        class="focus:bg-primary focus:text-primary-foreground sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:px-4 focus:py-2 focus:text-sm focus:font-medium"
    >
        ข้ามไปยังเนื้อหาหลัก
    </a>

    <div x-data x-init="$store.auth.load()" class="min-h-screen lg:flex">
        {{-- Sidebar (Desktop) --}}
        <aside
            class="border-border bg-surface hidden w-64 shrink-0 border-r lg:sticky lg:top-0 lg:flex lg:h-screen lg:flex-col"
        >
            <x-dashboard.brand :portal-label="$portalLabel" class="px-5 py-4" />
            <x-dashboard.sidebar-nav :portal="$portal" class="flex-1 overflow-y-auto" />
            <x-dashboard.user-panel />
        </aside>

        {{-- Sidebar (Mobile Drawer) — ใช้ <dialog> มาตรฐานเพื่อให้ได้ Focus trap และปิดด้วย Esc --}}
        <dialog
            id="dashboard-drawer"
            x-ref="drawer"
            closedby="any"
            aria-label="เมนูแดชบอร์ด"
            class="bg-surface text-foreground m-0 h-dvh max-h-dvh w-72 max-w-[85vw] flex-col p-0 shadow-xl open:flex lg:hidden"
        >
            <div class="border-border flex items-center gap-2 border-b px-4 py-3">
                <x-dashboard.brand :portal-label="$portalLabel" class="flex-1" />
                <form method="dialog">
                    <button
                        type="submit"
                        aria-label="ปิดเมนู"
                        class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring inline-flex min-h-10 min-w-10 items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-2"
                    >
                        <x-ui.icon name="close" />
                    </button>
                </form>
            </div>
            <x-dashboard.sidebar-nav :portal="$portal" class="flex-1 overflow-y-auto" />
            <x-dashboard.user-panel />
        </dialog>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="border-border bg-surface/95 sticky top-0 z-20 border-b backdrop-blur">
                <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-8">
                    <button
                        type="button"
                        aria-label="เปิดเมนู"
                        aria-controls="dashboard-drawer"
                        aria-haspopup="dialog"
                        class="text-foreground hover:bg-muted focus-visible:outline-ring -ml-1 inline-flex min-h-10 min-w-10 items-center justify-center rounded-md focus-visible:outline-2 focus-visible:outline-offset-2 lg:hidden"
                        x-on:click="$refs.drawer.showModal()"
                    >
                        <x-ui.icon name="menu" />
                    </button>
                    <h1 class="text-foreground min-w-0 flex-1 truncate text-lg font-semibold">
                        {{ $heading }}
                    </h1>
                    <x-ui.button variant="ghost" size="sm" :href="route('home')">
                        กลับหน้าสาธารณะ
                    </x-ui.button>
                </div>
            </header>

            <main id="main-content" class="flex-1 space-y-6 p-4 sm:p-6 lg:p-8">
                @if ($portal === 'employer')
                    <x-dashboard.company-status-banner />
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>

    <x-ui.toast-region />
</body>
</html>
