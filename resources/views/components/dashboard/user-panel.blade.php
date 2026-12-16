{{-- ส่วนข้อมูลผู้ใช้ท้าย Sidebar — ใช้ข้อมูลจาก $store.auth (GET /api/v1/auth/me) --}}
<div {{ $attributes->merge(['class' => 'border-border border-t p-4']) }}>
    {{-- loading --}}
    <div x-show="$store.auth.loading || !$store.auth.loaded" class="space-y-2" aria-hidden="true">
        <div class="bg-muted h-4 w-32 animate-pulse rounded"></div>
        <div class="bg-muted h-3 w-40 animate-pulse rounded"></div>
    </div>

    {{-- error --}}
    <div x-show="!$store.auth.loading && $store.auth.error" x-cloak class="space-y-2">
        <p class="text-muted-foreground text-sm">ไม่สามารถโหลดข้อมูลผู้ใช้ได้</p>
        <x-ui.button variant="outline" size="sm" x-on:click="$store.auth.load()">
            ลองใหม่
        </x-ui.button>
    </div>

    {{-- ready --}}
    <div x-show="!$store.auth.loading && $store.auth.user" x-cloak class="space-y-3">
        <div class="min-w-0">
            <p
                class="text-foreground truncate text-sm font-semibold"
                x-text="$store.auth.user?.name"
            ></p>
            <p
                class="text-muted-foreground truncate text-xs"
                x-text="$store.auth.user?.company?.name ?? $store.auth.user?.email"
            ></p>
        </div>
    </div>

    <x-ui.button
        variant="ghost"
        size="sm"
        class="mt-3 w-full justify-start"
        loading="$store.auth.loggingOut"
        x-on:click="$store.auth.logout({{ Js::from(route('login')) }})"
    >
        <x-ui.icon name="logout" x-show="!$store.auth.loggingOut" />
        <span>ออกจากระบบ</span>
    </x-ui.button>
</div>
