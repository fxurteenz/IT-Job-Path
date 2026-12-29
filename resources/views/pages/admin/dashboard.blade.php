@php
    // การ์ดคิวรอจัดกลุ่ม (key = data.queues) → ลิงก์ไปแท็บคำใหม่ / ประกาศที่ติดคำใหม่
    $queueCards = [
        [
            'key' => 'unmapped_skills_count',
            'label' => 'ทักษะใหม่รอจัดกลุ่ม',
            'unit' => 'คำ',
            'icon' => 'tag',
            'action' => 'ไปจัดกลุ่มทักษะ',
            'href' => route('admin.skills', ['group' => 'unmapped']),
        ],
        [
            'key' => 'unmapped_job_roles_count',
            'label' => 'ตำแหน่งงานใหม่รอจัดกลุ่ม',
            'unit' => 'คำ',
            'icon' => 'layers',
            'action' => 'ไปจัดกลุ่มตำแหน่งงาน',
            'href' => route('admin.job-roles', ['group' => 'unmapped']),
        ],
        [
            'key' => 'postings_pending_mapping_count',
            'label' => 'ประกาศที่รอจัดกลุ่มคำใหม่',
            'unit' => 'ประกาศ',
            'icon' => 'briefcase',
            'action' => 'ดูประกาศที่รอ',
            'href' => route('admin.job-postings', ['mapping' => 'pending_mapping']),
        ],
    ];

    // การ์ดยอดรวมระบบ (key = data.totals)
    $totalCards = [
        [
            'key' => 'published_postings_count',
            'label' => 'ประกาศที่เผยแพร่',
            'icon' => 'briefcase',
            'tone' => 'bg-success-soft text-success',
            'href' => route('admin.job-postings', ['status' => 'approved']),
        ],
        [
            'key' => 'active_companies_count',
            'label' => 'บริษัทที่ใช้งานปกติ',
            'icon' => 'building',
            'tone' => 'bg-success-soft text-success',
            'href' => route('admin.companies', ['status' => 'approved']),
        ],
        [
            'key' => 'suspended_companies_count',
            'label' => 'บริษัทที่ถูกระงับ',
            'icon' => 'ban',
            'tone' => 'bg-danger-soft text-danger',
            'href' => route('admin.companies', ['status' => 'rejected']),
        ],
        [
            'key' => 'canonical_job_roles_count',
            'label' => 'ตำแหน่งงานกลาง',
            'icon' => 'layers',
            'tone' => 'bg-secondary text-secondary-foreground',
            'href' => route('admin.job-roles'),
        ],
        [
            'key' => 'canonical_skills_count',
            'label' => 'ทักษะกลาง',
            'icon' => 'tag',
            'tone' => 'bg-secondary text-secondary-foreground',
            'href' => route('admin.skills'),
        ],
    ];

    // รายการคำใหม่ล่าสุด 2 ชุด (list = getter ใน adminDashboard.js)
    $unmappedLists = [
        [
            'id' => 'dashboard-unmapped-skills',
            'title' => 'ทักษะ',
            'list' => 'unmappedSkills',
            'empty' => 'ไม่มีทักษะใหม่รอจัดกลุ่ม',
            'action' => 'จัดกลุ่มทักษะ',
            'href' => route('admin.skills', ['group' => 'unmapped']),
        ],
        [
            'id' => 'dashboard-unmapped-job-roles',
            'title' => 'ตำแหน่งงาน',
            'list' => 'unmappedJobRoles',
            'empty' => 'ไม่มีตำแหน่งงานใหม่รอจัดกลุ่ม',
            'action' => 'จัดกลุ่มตำแหน่งงาน',
            'href' => route('admin.job-roles', ['group' => 'unmapped']),
        ],
    ];

    $panelClass = 'border-border bg-surface flex flex-col rounded-xl border';
    $panelHeaderClass = 'border-border flex items-center justify-between gap-3 border-b px-5 py-4';
    $linkClass = 'text-primary focus-visible:outline-ring rounded text-sm font-medium hover:underline focus-visible:outline-2 focus-visible:outline-offset-2';
    $cardClass = 'border-border bg-surface hover:border-primary/40 hover:bg-muted/40 focus-visible:outline-ring flex h-full rounded-xl border p-5 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2';
@endphp

<x-layouts.dashboard title="แดชบอร์ดผู้ดูแลระบบ — IT-Job-Path" heading="ภาพรวมระบบ" portal="admin">
    <div
        x-data="adminDashboard({
            companiesUrl: {{ Js::from(route('admin.companies')) }},
            jobPostingsUrl: {{ Js::from(route('admin.job-postings')) }},
        })"
        class="space-y-8"
    >
        {{-- ส่วนหัว + ปุ่มคำนวณสถิติ (อยู่นอก state ของภาพรวม จึงกดได้แม้โหลดภาพรวมไม่สำเร็จ) --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-muted-foreground text-sm">คำใหม่ที่รอจัดกลุ่ม ยอดรวมของระบบ และบริษัทกับประกาศงานล่าสุดที่ควรตรวจ</p>
            <x-ui.button
                variant="outline"
                x-on:click="openRecalculate()"
                aria-haspopup="dialog"
                class="shrink-0"
            >
                <x-ui.icon name="refresh" class="size-4" />
                คำนวณสถิติใหม่ทั้งหมด
            </x-ui.button>
        </div>

        {{-- Loading: Skeleton การ์ด + รายการ --}}
        <div x-show="state === 'loading'" class="space-y-8">
            <p role="status" class="sr-only">กำลังโหลดข้อมูลภาพรวมระบบ…</p>
            <div aria-hidden="true" class="grid gap-4 md:grid-cols-3">
                @foreach ($queueCards as $card)
                    <div class="border-border bg-surface animate-pulse rounded-xl border p-5">
                        <div class="bg-muted h-4 w-32 rounded"></div>
                        <div class="bg-muted mt-4 h-8 w-16 rounded"></div>
                        <div class="bg-muted mt-4 h-4 w-28 rounded"></div>
                    </div>
                @endforeach
            </div>
            <div aria-hidden="true" class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                @foreach ($totalCards as $card)
                    <div class="border-border bg-surface animate-pulse rounded-xl border p-5">
                        <div class="bg-muted size-9 rounded-lg"></div>
                        <div class="bg-muted mt-4 h-7 w-12 rounded"></div>
                        <div class="bg-muted mt-2 h-4 w-20 rounded"></div>
                    </div>
                @endforeach
            </div>
            <div aria-hidden="true" class="grid gap-4 lg:grid-cols-2">
                @for ($i = 0; $i < 4; $i++)
                    <div class="border-border bg-surface animate-pulse rounded-xl border p-5">
                        <div class="bg-muted h-5 w-32 rounded"></div>
                        @for ($j = 0; $j < 3; $j++)
                            <div class="border-border mt-4 space-y-2 border-t pt-4">
                                <div class="bg-muted h-4 w-2/3 rounded"></div>
                                <div class="bg-muted h-3 w-1/3 rounded"></div>
                            </div>
                        @endfor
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
            <p class="text-foreground font-semibold">โหลดข้อมูลภาพรวมระบบไม่สำเร็จ</p>
            <p class="text-muted-foreground text-sm" x-text="errorMessage"></p>
            <x-ui.button variant="outline" x-on:click="load()">ลองใหม่</x-ui.button>
        </div>

        {{-- Ready (แสดงข้อมูลจาก API ผ่าน x-text เท่านั้น) --}}
        <div x-show="state === 'ready'" x-cloak class="space-y-8">
            {{-- การ์ดคิวรอจัดกลุ่ม: มีงานค้าง = สีเตือน, ไม่มี = สีเขียว --}}
            <section aria-labelledby="dashboard-queues-heading" class="space-y-3">
                <h2 id="dashboard-queues-heading" class="text-foreground text-base font-semibold">
                    งานที่รอจัดกลุ่ม
                </h2>
                <ul class="grid gap-4 md:grid-cols-3">
                    @foreach ($queueCards as $card)
                        <li>
                            <a
                                href="{{ $card['href'] }}"
                                data-queue="{{ $card['key'] }}"
                                class="{{ $cardClass }} items-start gap-4"
                            >
                                <span
                                    x-bind:class="
                                        queueCount({{ Js::from($card['key']) }}) > 0
                                            ? 'bg-warning-soft text-foreground'
                                            : 'bg-success-soft text-success'
                                    "
                                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-lg"
                                >
                                    <x-ui.icon :name="$card['icon']" class="size-5" />
                                </span>
                                <span class="flex h-full min-w-0 flex-col">
                                    <span
                                        class="text-foreground text-sm font-medium"
                                        >{{ $card['label'] }}</span
                                    >
                                    <span class="mt-2 flex items-baseline gap-1.5">
                                        <span
                                            class="text-foreground text-3xl font-semibold tabular-nums"
                                            x-text="formatCount(queueCount({{ Js::from($card['key']) }}))"
                                        ></span>
                                        <span
                                            class="text-muted-foreground text-sm"
                                            >{{ $card['unit'] }}</span
                                        >
                                    </span>
                                    <span
                                        class="text-primary mt-auto inline-flex items-center gap-1 pt-3 text-sm font-medium"
                                    >
                                        {{ $card['action'] }}
                                        <x-ui.icon name="arrow-right" class="size-4" />
                                    </span>
                                </span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- การ์ดยอดรวมระบบ --}}
            <section aria-labelledby="dashboard-totals-heading" class="space-y-3">
                <h2 id="dashboard-totals-heading" class="text-foreground text-base font-semibold">
                    ยอดรวมของระบบ
                </h2>
                <ul class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    @foreach ($totalCards as $card)
                        <li>
                            <a
                                href="{{ $card['href'] }}"
                                data-total="{{ $card['key'] }}"
                                class="{{ $cardClass }} flex-col"
                            >
                                <span
                                    class="{{ $card['tone'] }} inline-flex size-9 items-center justify-center rounded-lg"
                                >
                                    <x-ui.icon :name="$card['icon']" class="size-5" />
                                </span>
                                <span
                                    class="text-foreground mt-4 text-2xl font-semibold tabular-nums"
                                    x-text="formatCount(totalCount({{ Js::from($card['key']) }}))"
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

            {{-- รายการด่วนส่วนที่ 1: คำใหม่รอจัดกลุ่มล่าสุด --}}
            <section aria-labelledby="dashboard-unmapped-heading" class="space-y-3">
                <h2 id="dashboard-unmapped-heading" class="text-foreground text-base font-semibold">
                    คำใหม่รอจัดกลุ่มล่าสุด
                </h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($unmappedLists as $panel)
                        <section aria-labelledby="{{ $panel['id'] }}" class="{{ $panelClass }}">
                            <div class="{{ $panelHeaderClass }}">
                                <h3
                                    id="{{ $panel['id'] }}"
                                    class="text-foreground text-sm font-semibold"
                                >
                                    {{ $panel['title'] }}
                                </h3>
                                <a
                                    href="{{ $panel['href'] }}"
                                    class="{{ $linkClass }}"
                                    >{{ $panel['action'] }}</a
                                >
                            </div>
                            <ul
                                x-show="{{ $panel['list'] }}.length > 0"
                                class="divide-border divide-y"
                            >
                                <template x-for="term in {{ $panel['list'] }}" :key="term.id">
                                    <li class="flex items-start justify-between gap-3 px-5 py-4">
                                        <div class="min-w-0">
                                            <p
                                                class="text-foreground font-medium break-words"
                                                x-text="term.name"
                                            ></p>
                                            <p
                                                class="text-muted-foreground mt-0.5 text-sm break-words"
                                            >
                                                <span
                                                    x-text="
                                                        term.requested_by_company ?? 'ไม่ระบุบริษัท'
                                                    "
                                                ></span>
                                                <span aria-hidden="true">·</span>
                                                <span
                                                    x-text="formatThaiDate(term.created_at)"
                                                ></span>
                                            </p>
                                        </div>
                                        <x-ui.badge variant="warning" class="shrink-0">
                                            <span
                                                x-text="
                                                    `ใช้ใน ${formatCount(term.postings_count)} ประกาศ`
                                                "
                                            ></span>
                                        </x-ui.badge>
                                    </li>
                                </template>
                            </ul>
                            <p
                                x-show="{{ $panel['list'] }}.length === 0"
                                class="text-muted-foreground flex flex-1 items-center justify-center gap-2 px-5 py-10 text-sm"
                            >
                                <x-ui.icon name="check-circle" class="text-success size-5" />
                                {{ $panel['empty'] }}
                            </p>
                        </section>
                    @endforeach
                </div>
            </section>

            {{-- รายการด่วนส่วนที่ 2: บริษัทและประกาศล่าสุดสำหรับตรวจแบบ Post-Moderation --}}
            <section aria-labelledby="dashboard-recent-heading" class="space-y-3">
                <h2 id="dashboard-recent-heading" class="text-foreground text-base font-semibold">
                    รายการล่าสุดสำหรับตรวจสอบ
                </h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    <section aria-labelledby="dashboard-recent-companies" class="{{ $panelClass }}">
                        <div class="{{ $panelHeaderClass }}">
                            <h3
                                id="dashboard-recent-companies"
                                class="text-foreground text-sm font-semibold"
                            >
                                บริษัทสมัครใหม่
                            </h3>
                            <a href="{{ route('admin.companies') }}" class="{{ $linkClass }}"
                                >ดูบริษัททั้งหมด</a
                            >
                        </div>
                        <ul x-show="recentCompanies.length > 0" class="divide-border divide-y">
                            <template x-for="company in recentCompanies" :key="company.id">
                                <li class="flex items-start justify-between gap-3 px-5 py-4">
                                    <div class="min-w-0">
                                        <a
                                            x-bind:href="companyUrl(company)"
                                            x-text="company.name"
                                            class="text-foreground hover:text-primary focus-visible:outline-ring rounded font-medium break-words hover:underline focus-visible:outline-2 focus-visible:outline-offset-2"
                                        ></a>
                                        <p
                                            class="text-muted-foreground mt-0.5 text-sm break-all"
                                            x-text="company.contact_email ?? '—'"
                                        ></p>
                                        <p class="text-muted-foreground mt-0.5 text-sm">
                                            สมัครเมื่อ
                                            <span
                                                x-text="formatThaiDate(company.created_at)"
                                            ></span>
                                            <span aria-hidden="true">·</span>
                                            <span
                                                x-text="
                                                    `เผยแพร่ ${formatCount(company.published_postings_count)} ประกาศ`
                                                "
                                            ></span>
                                        </p>
                                    </div>
                                    <x-ui.badge
                                        variant-bind="companyStatusVariant(company.status)"
                                        x-text="companyStatusLabel(company.status)"
                                        class="shrink-0"
                                    />
                                </li>
                            </template>
                        </ul>
                        <p
                            x-show="recentCompanies.length === 0"
                            class="text-muted-foreground flex flex-1 items-center justify-center px-5 py-10 text-sm"
                        >ยังไม่มีบริษัทสมัครเข้ามา</p>
                    </section>

                    <section aria-labelledby="dashboard-recent-postings" class="{{ $panelClass }}">
                        <div class="{{ $panelHeaderClass }}">
                            <h3
                                id="dashboard-recent-postings"
                                class="text-foreground text-sm font-semibold"
                            >
                                ประกาศงานล่าสุด
                            </h3>
                            <a href="{{ route('admin.job-postings') }}" class="{{ $linkClass }}"
                                >ดูประกาศทั้งหมด</a
                            >
                        </div>
                        <ul x-show="recentJobPostings.length > 0" class="divide-border divide-y">
                            <template x-for="posting in recentJobPostings" :key="posting.id">
                                <li class="flex items-start justify-between gap-3 px-5 py-4">
                                    <div class="min-w-0">
                                        <a
                                            x-bind:href="jobPostingUrl(posting)"
                                            x-text="posting.title"
                                            class="text-foreground hover:text-primary focus-visible:outline-ring rounded font-medium break-words hover:underline focus-visible:outline-2 focus-visible:outline-offset-2"
                                        ></a>
                                        <p
                                            class="text-muted-foreground mt-0.5 text-sm break-words"
                                            x-text="posting.company_name"
                                        ></p>
                                        <p class="text-muted-foreground mt-0.5 text-sm break-words">
                                            <span x-text="posting.job_role_name"></span>
                                            <span
                                                x-show="posting.approved_at"
                                                x-text="
                                                    `· เผยแพร่เมื่อ ${formatThaiDate(posting.approved_at)}`
                                                "
                                            ></span>
                                        </p>
                                    </div>
                                    <div class="flex shrink-0 flex-col items-end gap-1.5">
                                        <x-ui.badge
                                            variant-bind="postingStatusVariant(posting.status)"
                                            x-text="postingStatusLabel(posting.status)"
                                        />
                                        <x-ui.badge
                                            variant="warning"
                                            x-show="
                                                posting.status?.value !== 'rejected' &&
                                                posting.is_counted_in_stats === false
                                            "
                                        >
                                            ยังไม่นับเข้าสถิติ
                                        </x-ui.badge>
                                    </div>
                                </li>
                            </template>
                        </ul>
                        <p
                            x-show="recentJobPostings.length === 0"
                            class="text-muted-foreground flex flex-1 items-center justify-center px-5 py-10 text-sm"
                        >ยังไม่มีประกาศงานที่เผยแพร่</p>
                    </section>
                </div>
            </section>
        </div>

        {{-- Modal ยืนยันคำนวณสถิติใหม่ทั้งหมด (ระหว่างทำงานปิดด้วย Esc / พื้นหลัง / ✕ ไม่ได้) --}}
        <x-ui.modal
            id="recalculate-stats-modal"
            title="ยืนยันคำนวณสถิติใหม่ทั้งหมด?"
            x-ref="recalculateDialog"
            x-on:cancel="recalculating && $event.preventDefault()"
            x-on:submit="recalculating && $event.preventDefault()"
        >
            <div class="space-y-4 text-sm">
                <p class="text-foreground leading-relaxed">ระบบจะล้างตัวเลขสถิติความต้องการทักษะเดิมของทุกตำแหน่งงาน แล้วนับใหม่จากประกาศงานที่มีอยู่ตอนนี้</p>
                <ul class="text-muted-foreground list-disc space-y-1.5 pl-5 leading-relaxed">
                    <li>ไม่แก้ไขประกาศงาน บริษัท ทักษะ หรือตำแหน่งงาน</li>
                    <li>ประกาศที่ยังมีคำใหม่รอจัดกลุ่มจะยังไม่ถูกนับ</li>
                    <li>ปกติระบบอัปเดตสถิติให้เอง ใช้ปุ่มนี้เมื่อพบว่าตัวเลขไม่ตรง</li>
                </ul>
                <p
                    x-show="recalculating"
                    x-cloak
                    role="status"
                    class="text-foreground font-medium"
                >กำลังคำนวณ อาจใช้เวลาสักครู่ กรุณาอย่าปิดหน้านี้</p>
            </div>

            <x-slot:footer>
                <x-ui.button
                    variant="outline"
                    x-bind:disabled="recalculating"
                    x-on:click="closeRecalculate()"
                >
                    ยกเลิก
                </x-ui.button>
                <x-ui.button loading="recalculating" x-on:click="confirmRecalculate()">
                    ยืนยันคำนวณใหม่
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-layouts.dashboard>
