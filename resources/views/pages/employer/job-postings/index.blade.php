@php
    // Modal ยืนยันก่อนดำเนินการ (x-ref ของแต่ละอัน = "{action}Dialog" ตาม employerJobPostingList.js)
    $confirmDialogs = [
        'withdraw' => [
            'title' => 'ดึงประกาศกลับเป็นฉบับร่าง?',
            'description' => 'ประกาศจะถูกถอนออกจากคิวรอตรวจสอบและกลับเป็นฉบับร่าง คุณสามารถแก้ไขแล้วส่งขออนุมัติใหม่ได้',
            'confirm' => 'ดึงกลับเป็นฉบับร่าง',
            'variant' => 'primary',
        ],
        'close' => [
            'title' => 'ปิดรับสมัครประกาศนี้?',
            'description' => 'ประกาศจะไม่แสดงต่อผู้หางานอีก และไม่สามารถแก้ไขหรือเปิดใหม่ได้ (คัดลอกเป็นประกาศใหม่ได้)',
            'confirm' => 'ปิดรับสมัคร',
            'variant' => 'danger',
        ],
        'delete' => [
            'title' => 'ลบประกาศงานนี้?',
            'description' => 'ประกาศจะถูกลบออกจากรายการของบริษัท การกระทำนี้ย้อนกลับไม่ได้',
            'confirm' => 'ลบประกาศ',
            'variant' => 'danger',
        ],
    ];
@endphp

<x-layouts.dashboard
    title="ประกาศงานของฉัน — IT-Job-Path"
    heading="ประกาศงานของฉัน"
    portal="employer"
>
    <div
        x-data="employerJobPostingList({
            createUrl: {{ Js::from(route('employer.job-postings.create')) }},
            editUrlTemplate: {{ Js::from(route('employer.job-postings.edit', ['id' => '__ID__'])) }},
        })"
        class="space-y-6"
    >
        {{-- ส่วนหัว: คำอธิบาย + ปุ่มสร้างประกาศ (ซ่อนเมื่อบริษัทไม่ผ่านการอนุมัติ) --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-muted-foreground text-sm">จัดการประกาศงานทั้งหมดของบริษัท ติดตามสถานะการตรวจสอบ และปิดรับสมัครเมื่อได้ผู้สมัครแล้ว</p>
            <template x-if="canCreate">
                <x-ui.button :href="route('employer.job-postings.create')" class="shrink-0">
                    <x-ui.icon name="plus-circle" class="size-4" />
                    สร้างประกาศงาน
                </x-ui.button>
            </template>
        </div>

        {{-- ตัวกรอง: ค้นหา + แท็บสถานะ 6 แท็บ (ตัวเลขจาก meta.status_counts) --}}
        <div class="space-y-4">
            <form role="search" x-on:submit.prevent="applySearch()" class="max-w-md">
                <label for="job-posting-search" class="sr-only">ค้นหาประกาศงาน</label>
                <div class="relative">
                    <x-ui.icon
                        name="search"
                        class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                    />
                    <input
                        id="job-posting-search"
                        type="search"
                        x-model="searchInput"
                        x-on:input="onSearchInput()"
                        placeholder="ค้นหาจากชื่อตำแหน่งหรือสถานที่"
                        autocomplete="off"
                        class="border-border bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border py-2 pr-3 pl-9 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
                    />
                </div>
            </form>

            <nav aria-label="กรองตามสถานะประกาศ" class="-mx-1 overflow-x-auto px-1 pb-1">
                <ul class="flex min-w-max gap-2">
                    <template x-for="tab in tabs" :key="tab.value">
                        <li>
                            <button
                                type="button"
                                x-on:click="selectStatus(tab.value)"
                                x-bind:aria-pressed="
                                    filters.status === tab.value ? 'true' : 'false'
                                "
                                x-bind:class="
                                    filters.status === tab.value
                                        ? 'bg-primary text-primary-foreground border-primary'
                                        : 'bg-surface text-foreground border-border hover:bg-muted'
                                "
                                class="focus-visible:outline-ring inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-full border px-4 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                <span x-text="tab.label"></span>
                                <span
                                    x-text="countFor(tab)"
                                    x-bind:class="
                                        filters.status === tab.value
                                            ? 'bg-primary-foreground/20'
                                            : 'bg-muted text-muted-foreground'
                                    "
                                    class="min-w-6 rounded-full px-1.5 text-center text-xs tabular-nums"
                                ></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </nav>
        </div>

        <div x-ref="listTop" class="scroll-mt-24">
            {{-- Loading: Skeleton --}}
            <div x-show="state === 'loading'">
                <p role="status" class="sr-only">กำลังโหลดรายการประกาศงาน…</p>
                <ul aria-hidden="true" class="space-y-4">
                    @for ($i = 0; $i < 3; $i++)
                        <li class="border-border bg-surface animate-pulse rounded-xl border p-5">
                            <div class="bg-muted h-5 w-1/2 rounded"></div>
                            <div class="bg-muted mt-3 h-4 w-3/4 rounded"></div>
                            <div class="bg-muted mt-2 h-4 w-1/3 rounded"></div>
                            <div class="mt-5 flex gap-2">
                                <div class="bg-muted h-9 w-20 rounded-md"></div>
                                <div class="bg-muted h-9 w-24 rounded-md"></div>
                            </div>
                        </li>
                    @endfor
                </ul>
            </div>

            {{-- Error: ข้อความ + ปุ่มลองใหม่ --}}
            <div
                x-show="state === 'error'"
                x-cloak
                role="alert"
                class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-6 py-12 text-center"
            >
                <x-ui.icon name="alert" class="text-danger size-8" />
                <p class="text-foreground font-semibold">โหลดรายการประกาศงานไม่สำเร็จ</p>
                <p class="text-muted-foreground text-sm" x-text="errorMessage"></p>
                <x-ui.button variant="outline" x-on:click="load()">ลองใหม่</x-ui.button>
            </div>

            {{-- Empty: บริษัทยังไม่มีประกาศเลย → CTA สร้างประกาศแรก --}}
            <div x-show="state === 'ready' && postings.length === 0 && !hasFilters" x-cloak>
                <x-ui.empty-state title="ยังไม่มีประกาศงาน" icon="briefcase">
                    เริ่มสร้างประกาศงานแรกของบริษัท แล้วส่งให้ผู้ดูแลระบบตรวจสอบก่อนเผยแพร่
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

            {{-- Empty: มีตัวกรองแต่ไม่พบรายการ --}}
            <div x-show="state === 'ready' && postings.length === 0 && hasFilters" x-cloak>
                <x-ui.empty-state title="ไม่พบประกาศงานที่ตรงกับตัวกรอง" icon="search">
                    ลองเปลี่ยนสถานะหรือคำค้นหา หรือล้างตัวกรองเพื่อดูประกาศทั้งหมด
                    <x-slot:actions>
                        <x-ui.button variant="outline" x-on:click="clearFilters()">
                            ล้างตัวกรอง</x-ui.button
                        >
                    </x-slot:actions>
                </x-ui.empty-state>
            </div>

            {{-- Ready: รายการประกาศ (ข้อมูลจาก API แสดงผ่าน x-text เท่านั้น) --}}
            <div
                x-show="state === 'ready' && postings.length > 0"
                x-cloak
                x-bind:aria-busy="refreshing ? 'true' : 'false'"
                x-bind:class="refreshing && 'pointer-events-none opacity-60'"
                class="space-y-6 transition-opacity"
            >
                <p class="text-muted-foreground text-sm" aria-live="polite">พบ <span x-text="meta?.total ??
                        0"></span> ประกาศ</p>

                <ul class="space-y-4">
                    <template x-for="posting in postings" :key="posting.id">
                        <li>
                            <article
                                x-bind:aria-labelledby="'posting-title-' + posting.id"
                                class="border-border bg-surface rounded-xl border p-5 shadow-sm"
                            >
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <h2
                                            x-bind:id="'posting-title-' + posting.id"
                                            x-text="posting.title"
                                            class="text-foreground text-base font-semibold break-words"
                                        ></h2>
                                        <p class="text-muted-foreground text-sm">
                                            <span x-text="posting.job_role?.name"></span>
                                            <span aria-hidden="true">·</span>
                                            <span x-text="posting.employment_type?.label"></span>
                                            <span aria-hidden="true">·</span>
                                            <span x-text="posting.work_mode?.label"></span>
                                            <template x-if="posting.location">
                                                <span>
                                                    <span aria-hidden="true">·</span>
                                                    <span x-text="posting.location"></span>
                                                </span>
                                            </template>
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap gap-2">
                                        <x-ui.badge
                                            variant-bind="statusBadgeVariant(posting.status.value)"
                                            x-text="posting.status.label"
                                        />
                                        <x-ui.badge
                                            variant="warning"
                                            x-show="posting.is_expired === true"
                                        >
                                            <x-ui.icon name="clock" class="size-3.5" />
                                            หมดเขตรับสมัครแล้ว
                                        </x-ui.badge>
                                    </div>
                                </div>

                                <dl
                                    class="mt-4 grid grid-cols-2 gap-x-6 gap-y-3 text-sm sm:grid-cols-4"
                                >
                                    <div>
                                        <dt class="text-muted-foreground">เงินเดือน</dt>
                                        <dd
                                            class="text-foreground font-medium"
                                            x-text="
                                                formatSalary(posting.salary_min, posting.salary_max)
                                            "
                                        ></dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted-foreground">จำนวนที่รับ</dt>
                                        <dd class="text-foreground font-medium">
                                            <span x-text="posting.positions"></span> อัตรา
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted-foreground">ทักษะที่ต้องการ</dt>
                                        <dd class="text-foreground font-medium">
                                            <span x-text="posting.skills_count ?? 0"></span> ทักษะ
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-muted-foreground">วันหมดเขต</dt>
                                        <dd
                                            class="text-foreground font-medium"
                                            x-text="
                                                posting.expires_at
                                                    ? formatThaiDate(posting.expires_at)
                                                    : 'ไม่กำหนด'
                                            "
                                        ></dd>
                                    </div>
                                </dl>

                                {{-- เหตุผลที่ไม่อนุมัติ (เฉพาะสถานะ rejected) --}}
                                <template
                                    x-if="
                                        posting.status.value === 'rejected' &&
                                        posting.rejection_reason
                                    "
                                >
                                    <div
                                        class="border-danger/25 bg-danger-soft mt-4 flex gap-3 rounded-lg border p-3 text-sm"
                                    >
                                        <x-ui.icon name="alert" class="text-danger mt-0.5 size-4" />
                                        <div class="min-w-0">
                                            <p class="text-danger font-semibold">เหตุผลที่ไม่อนุมัติ</p>
                                            <p
                                                class="text-foreground mt-1 break-words whitespace-pre-line"
                                                x-text="posting.rejection_reason"
                                            ></p>
                                        </div>
                                    </div>
                                </template>

                                <div
                                    class="border-border mt-4 flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-center sm:justify-between"
                                >
                                    <p class="text-muted-foreground text-xs">
                                        แก้ไขล่าสุด
                                        <span x-text="formatThaiDate(posting.updated_at)"></span>
                                    </p>

                                    {{-- ปุ่มตามสถานะประกาศ × สถานะบริษัท (actionsFor ใน employerJobPostingList.js) --}}
                                    <div class="flex flex-wrap items-center gap-2">
                                        <template x-if="actionsFor(posting).edit">
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                href="#"
                                                x-bind:href="editUrl(posting.id)"
                                            >
                                                แก้ไข
                                            </x-ui.button>
                                        </template>

                                        <template x-if="actionsFor(posting).submit">
                                            <x-ui.button
                                                size="sm"
                                                x-bind:disabled="
                                                    actionsFor(posting).submitDisabled ||
                                                    submittingId !== null
                                                "
                                                x-bind:aria-busy="
                                                    submittingId === posting.id ? 'true' : null
                                                "
                                                x-bind:aria-describedby="
                                                    actionsFor(posting).submitDisabled
                                                        ? 'submit-hint-' + posting.id
                                                        : null
                                                "
                                                x-on:click="submitPosting(posting)"
                                            >
                                                <span
                                                    x-text="
                                                        submittingId === posting.id
                                                            ? 'กำลังส่ง…'
                                                            : 'ส่งขออนุมัติ'
                                                    "
                                                ></span>
                                            </x-ui.button>
                                        </template>

                                        <template x-if="actionsFor(posting).withdraw">
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                x-on:click="openConfirm('withdraw', posting)"
                                            >
                                                ดึงกลับเป็นฉบับร่าง
                                            </x-ui.button>
                                        </template>

                                        <template x-if="actionsFor(posting).close">
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                x-on:click="openConfirm('close', posting)"
                                            >
                                                ปิดรับสมัคร
                                            </x-ui.button>
                                        </template>

                                        <template x-if="actionsFor(posting).copy">
                                            <x-ui.button
                                                variant="ghost"
                                                size="sm"
                                                href="#"
                                                x-bind:href="copyUrl(posting.id)"
                                            >
                                                <span
                                                    x-text="
                                                        posting.status.value === 'closed'
                                                            ? 'คัดลอกสร้างประกาศใหม่'
                                                            : 'คัดลอก'
                                                    "
                                                ></span>
                                            </x-ui.button>
                                        </template>

                                        <template x-if="actionsFor(posting).delete">
                                            <x-ui.button
                                                variant="ghost"
                                                size="sm"
                                                class="text-danger"
                                                x-on:click="openConfirm('delete', posting)"
                                            >
                                                ลบ
                                            </x-ui.button>
                                        </template>
                                    </div>
                                </div>

                                <template
                                    x-if="
                                        actionsFor(posting).submit &&
                                        actionsFor(posting).submitDisabled
                                    "
                                >
                                    <p
                                        x-bind:id="'submit-hint-' + posting.id"
                                        class="text-muted-foreground mt-2 text-xs sm:text-right"
                                    >ส่งขออนุมัติได้หลังบริษัทได้รับการอนุมัติจากผู้ดูแลระบบ</p>
                                </template>
                            </article>
                        </li>
                    </template>
                </ul>

                {{-- Pagination --}}
                <nav
                    x-show="lastPage > 1"
                    aria-label="เลือกหน้ารายการประกาศ"
                    class="flex flex-wrap items-center justify-center gap-2"
                >
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        x-bind:disabled="filters.page <= 1"
                        x-on:click="goToPage(filters.page - 1)"
                    >
                        ก่อนหน้า
                    </x-ui.button>
                    <template x-for="page in pageNumbers" :key="page">
                        <button
                            type="button"
                            x-on:click="goToPage(page)"
                            x-text="page"
                            x-bind:aria-current="page === filters.page ? 'page' : null"
                            x-bind:aria-label="'หน้า ' + page"
                            x-bind:class="
                                page === filters.page
                                    ? 'bg-primary text-primary-foreground border-primary'
                                    : 'bg-surface text-foreground border-border hover:bg-muted'
                            "
                            class="focus-visible:outline-ring inline-flex min-h-9 min-w-9 cursor-pointer items-center justify-center rounded-md border text-sm font-medium tabular-nums focus-visible:outline-2 focus-visible:outline-offset-2"
                        ></button>
                    </template>
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        x-bind:disabled="filters.page >= lastPage"
                        x-on:click="goToPage(filters.page + 1)"
                    >
                        ถัดไป
                    </x-ui.button>
                </nav>
            </div>
        </div>

        {{-- Modal ยืนยัน (native <dialog>): ดึงกลับ / ปิดรับสมัคร / ลบ --}}
        @foreach ($confirmDialogs as $action => $dialog)
            <x-ui.modal
                :id="'confirm-' . $action"
                :title="$dialog['title']"
                x-ref="{{ $action }}Dialog"
                x-on:cancel="processing && $event.preventDefault()"
            >
                <p
                    class="text-foreground font-medium break-words"
                    x-text="confirming.posting?.title"
                ></p>
                <p class="text-muted-foreground mt-2 text-sm">{{ $dialog['description'] }}</p>

                <x-slot:footer>
                    <x-ui.button
                        variant="outline"
                        x-bind:disabled="processing"
                        x-on:click="closeConfirm()"
                    >
                        ยกเลิก
                    </x-ui.button>
                    <x-ui.button
                        :variant="$dialog['variant']"
                        loading="processing"
                        x-on:click="confirmAction()"
                    >
                        {{ $dialog['confirm'] }}
                    </x-ui.button>
                </x-slot:footer>
            </x-ui.modal>
        @endforeach
    </div>
</x-layouts.dashboard>
