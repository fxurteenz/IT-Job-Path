<div
    x-data
    role="region"
    aria-label="การแจ้งเตือน"
    class="pointer-events-none fixed right-4 bottom-4 z-50 flex w-full max-w-sm flex-col gap-2.5"
>
    <p class="visually-hidden">การแจ้งเตือนจากระบบ</p>
    <div aria-live="polite" class="visually-hidden" x-text="$store.toast.liveAnnouncement"></div>

    <template x-for="item in $store.toast.items" :key="item.id">
        <div
            class="border-border bg-surface pointer-events-auto flex items-start justify-between gap-3 rounded-lg border p-4 shadow-lg"
            :class="{
                'border-success/40': item.variant === 'success',
                'border-warning/50': item.variant === 'warning',
                'border-danger/40': item.variant === 'danger',
            }"
        >
            <div class="min-w-0 space-y-1.5">
                <p class="text-foreground text-sm" x-text="item.message"></p>
                <a
                    x-show="item.action"
                    x-bind:href="item.action?.href"
                    x-text="item.action?.label"
                    class="text-primary text-sm font-medium hover:underline"
                ></a>
            </div>
            <button
                type="button"
                aria-label="ปิดการแจ้งเตือน"
                class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring inline-flex min-h-8 min-w-8 shrink-0 items-center justify-center rounded-md focus-visible:outline-2"
                @click="$store.toast.dismiss(item.id)"
            >
                ✕
            </button>
        </div>
    </template>
</div>
