@php
    // การ์ดสรุปจำนวนประกาศ (key = meta.status_counts) → กดแล้วไปหน้ารายการพร้อมกรองสถานะ
    $statCards = [
        ['key' => 'all', 'label' => 'ประกาศทั้งหมด', 'icon' => 'briefcase', 'tone' => 'bg-secondary text-secondary-foreground'],
        ['key' => 'approved', 'label' => 'เผยแพร่แล้ว', 'icon' => 'check-circle', 'tone' => 'bg-success-soft text-success'],
        ['key' => 'draft', 'label' => 'ฉบับร่าง', 'icon' => 'inbox', 'tone' => 'bg-muted text-muted-foreground'],
        ['key' => 'closed', 'label' => 'ปิดรับสมัคร', 'icon' => 'clock', 'tone' => 'bg-secondary text-secondary-foreground'],
        ['key' => 'rejected', 'label' => 'ไม่อนุมัติ', 'icon' => 'alert', 'tone' => 'bg-danger-soft text-danger'],
    ];
@endphp

<x-layouts.dashboard title="แดชบอร์ดผู้ประกอบการ — IT-Job-Path" heading="ภาพรวม" portal="employer">
    <div x-data="employerDashboard" class="space-y-8">
        {{-- ส่วนหัว + ปุ่มลัดสร้างประกาศ (ซ่อนเมื่อบริษัทไม่ผ่านการอนุมัติ) --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-muted-foreground text-sm">สรุปภาพรวมและสถานะประกาศรับสมัครงานทั้งหมดของบริษัทคุณ</p>
            <template x-if="canCreate">
                <x-ui.button :href="route('employer.job-postings.create')" class="shrink-0">
                    <x-ui.icon name="plus-circle" class="size-4" />
                    สร้างประกาศงาน
                </x-ui.button>
            </template>
        </div>

        {{-- Loading: Skeleton การ์ด + รายการล่าสุด --}}
        <div x-show="state === 'loading'" class="space-y-8">
            <p role="status" class="sr-only">กำลังโหลดข้อมูลภาพรวม…</p>
            <div aria-hidden="true" class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                @foreach ($statCards as $card)
                    <div class="border-border bg-surface animate-pulse rounded-xl border p-5">
                        <div class="bg-muted size-9 rounded-lg"></div>
                        <div class="bg-muted mt-4 h-7 w-12 rounded"></div>
                        <div class="bg-muted mt-2 h-4 w-20 rounded"></div>
                    </div>
                @endforeach
            </div>
            <div
                aria-hidden="true"
                class="border-border bg-surface animate-pulse rounded-xl border p-5"
            >
                <div class="bg-muted h-5 w-40 rounded"></div>
                @for ($i = 0; $i < 3; $i++)
                    <div class="border-border mt-4 flex items-center justify-between border-t pt-4">
                        <div class="space-y-2">
                            <div class="bg-muted h-4 w-56 rounded"></div>
                            <div class="bg-muted h-3 w-32 rounded"></div>
                        </div>
                        <div class="bg-muted h-6 w-20 rounded-full"></div>
                    </div>
                @endfor
            </div>
        </div>

        {{-- Error: ข้อความ + ปุ่มลองใหม่ --}}
        <div
            x-show="state === 'error'"
            x-cloak
            role="alert"
            class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-6 py-12 text-center"
        >
            <x-ui.icon name="alert" class="text-danger size-8" />
            <p class="text-foreground font-semibold">โหลดข้อมูลภาพรวมไม่สำเร็จ</p>
            <p class="text-muted-foreground text-sm" x-text="errorMessage"></p>
            <x-ui.button variant="outline" x-on:click="load()">ลองใหม่</x-ui.button>
        </div>

        {{-- Ready --}}
        <div x-show="state === 'ready'" x-cloak class="space-y-8">
            {{-- การ์ดจำนวนประกาศตามสถานะ --}}
            <section aria-labelledby="dashboard-stats-heading">
                <h2 id="dashboard-stats-heading" class="sr-only">จำนวนประกาศงานตามสถานะ</h2>
                <ul class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    @foreach ($statCards as $card)
                        <li>
                            <a
                                href="{{ route('employer.job-postings.index', $card['key'] === 'all' ? [] : ['status' => $card['key']]) }}"
                                class="border-border bg-surface hover:border-primary/40 hover:bg-muted/40 focus-visible:outline-ring flex h-full flex-col rounded-xl border p-5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                <span
                                    class="{{ $card['tone'] }} inline-flex size-9 items-center justify-center rounded-lg"
                                >
                                    <x-ui.icon :name="$card['icon']" class="size-5" />
                                </span>
                                <span
                                    class="text-foreground mt-4 text-2xl font-semibold tabular-nums"
                                    x-text="countFor({{ Js::from($card['key']) }})"
                                ></span>
                                <span
                                    class="text-muted-foreground mt-1 text-sm"
                                    >{{ $card['label'] }}</span
                                >
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Empty: ยังไม่มีประกาศเลย → CTA สร้างประกาศแรก --}}
            <div x-show="!hasAnyPostings">
                <x-ui.empty-state title="ยังไม่มีประกาศงาน" icon="briefcase">
                    เริ่มสร้างประกาศงานแรกของบริษัทเพื่อเผยแพร่ให้นักศึกษาและผู้หางานเห็นได้ทันที
                    <x-slot:actions>
                        <template x-if="canCreate">
                            <x-ui.button :href="route('employer.job-postings.create')">
                                <x-ui.icon name="plus-circle" class="size-4" />
                                สร้างประกาศงานแรก
                            </x-ui.button>
                        </template>
                    </x-slot:actions>
                </x-ui.empty-state>
            </div>

            {{-- ประกาศที่แก้ไขล่าสุด 5 รายการ --}}
            <section
                x-show="hasAnyPostings"
                aria-labelledby="dashboard-latest-heading"
                class="border-border bg-surface rounded-xl border"
            >
                <div
                    class="border-border flex items-center justify-between gap-3 border-b px-5 py-4"
                >
                    <h2
                        id="dashboard-latest-heading"
                        class="text-foreground text-base font-semibold"
                    >
                        ประกาศงานล่าสุด
                    </h2>
                    <a
                        href="{{ route('employer.job-postings.index') }}"
                        class="text-primary focus-visible:outline-ring rounded text-sm font-medium hover:underline focus-visible:outline-2 focus-visible:outline-offset-2"
                    >
                        ดูทั้งหมด
                    </a>
                </div>

                <ul class="divide-border divide-y">
                    <template x-for="posting in latest" :key="posting.id">
                        <li
                            class="flex flex-col gap-2 px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <div class="min-w-0">
                                <p
                                    class="text-foreground font-medium break-words"
                                    x-text="posting.title"
                                ></p>
                                <p class="text-muted-foreground mt-0.5 text-sm">
                                    <span x-text="posting.job_role?.name"></span>
                                    <span aria-hidden="true">·</span>
                                    แก้ไขล่าสุด
                                    <span x-text="formatThaiDate(posting.updated_at)"></span>
                                </p>
                            </div>
                            <div class="flex shrink-0 flex-wrap gap-2">
                                <x-ui.badge
                                    variant-bind="statusBadgeVariant(posting.status.value)"
                                    x-text="posting.status.label"
                                />
                                <x-ui.badge
                                    variant="neutral"
                                    x-show="
                                        posting.status.value === 'approved' &&
                                        posting.is_counted_in_stats === false
                                    "
                                >
                                    <x-ui.icon name="tag" class="size-3.5" />
                                    รอจัดหมวดคำใหม่เข้าสถิติ
                                </x-ui.badge>
                                <x-ui.badge variant="warning" x-show="posting.is_expired === true">
                                    <x-ui.icon name="clock" class="size-3.5" />
                                    หมดเขตรับสมัครแล้ว
                                </x-ui.badge>
                            </div>
                        </li>
                    </template>
                </ul>
            </section>
        </div>
    </div>
</x-layouts.dashboard>
