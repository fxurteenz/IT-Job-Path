<x-layouts.dashboard
    title="จัดการประกาศรับสมัครงาน — IT-Job-Path"
    heading="ประกาศรับสมัครงาน"
    portal="admin"
>
    <div
        x-data="adminJobPostings({
            companiesUrl: {{ Js::from(route('admin.companies')) }},
        })"
        class="space-y-6"
    >
        {{-- คำอธิบายหน้าจอ --}}
        <div>
            <p class="text-muted-foreground text-sm">ตรวจสอบประกาศรับสมัครงานย้อนหลังแบบ Post-Moderation ดูรายละเอียดและทักษะที่ต้องการ และถอดถอนประกาศที่ผิดกติกาออกจากหน้าเว็บและสถิติได้ทันที (ไม่แสดงฉบับร่างของผู้ประกอบการ)</p>
        </div>

        {{-- ตัวกรอง: ค้นหา + สถานะการนับสถิติ + แท็บสถานะ 4 แท็บ (ตัวเลขจาก meta.status_counts) --}}
        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                <form role="search" x-on:submit.prevent="applySearch()" class="w-full max-w-md">
                    <label for="admin-posting-search" class="sr-only">ค้นหาประกาศงาน</label>
                    <div class="relative">
                        <x-ui.icon
                            name="search"
                            class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                        />
                        <input
                            id="admin-posting-search"
                            type="search"
                            x-model="searchInput"
                            x-on:input="onSearchInput()"
                            placeholder="ค้นหาชื่อประกาศงาน หรือชื่อบริษัท"
                            autocomplete="off"
                            class="border-border bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border py-2 pr-3 pl-9 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
                        />
                    </div>
                </form>

                <div class="flex flex-col gap-1.5 sm:w-60">
                    <label
                        for="admin-posting-mapping"
                        class="text-muted-foreground text-xs font-medium"
                    >
                        สถานะการนับเข้าสถิติ
                    </label>
                    <select
                        id="admin-posting-mapping"
                        x-effect="$el.value = filters.mapping"
                        x-on:change="selectMapping($event.target.value)"
                        class="border-border bg-surface text-foreground focus-visible:outline-ring min-h-11 w-full cursor-pointer rounded-md border px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
                    >
                        <option value="">ทุกสถานะสถิติ</option>
                        <option value="counted">นับเข้าสถิติแล้ว</option>
                        <option value="pending_mapping">รอจัดกลุ่มคำใหม่</option>
                    </select>
                </div>
            </div>

            {{-- ป้ายกรองเฉพาะบริษัท (มาจากลิงก์ในหน้า /admin/companies) --}}
            <div
                x-show="filters.company_id !== null"
                x-cloak
                class="flex flex-wrap items-center gap-2 text-sm"
            >
                <span
                    class="bg-secondary text-secondary-foreground border-border inline-flex max-w-full items-center gap-2 rounded-full border py-1 pr-1 pl-3"
                >
                    <x-ui.icon name="building" class="size-4 shrink-0" />
                    <span class="truncate">
                        เฉพาะบริษัท:
                        <span
                            class="font-semibold"
                            x-text="companyFilterName || 'รหัส ' + filters.company_id"
                        ></span>
                    </span>
                    <button
                        type="button"
                        x-on:click="clearCompanyFilter()"
                        aria-label="ยกเลิกการกรองเฉพาะบริษัทนี้"
                        class="hover:bg-muted focus-visible:outline-ring inline-flex size-7 shrink-0 cursor-pointer items-center justify-center rounded-full focus-visible:outline-2 focus-visible:outline-offset-2"
                    >
                        <x-ui.icon name="close" class="size-4" />
                    </button>
                </span>
                <a
                    href="{{ route('admin.companies') }}"
                    class="text-primary focus-visible:outline-ring rounded-sm text-xs hover:underline focus-visible:outline-2 focus-visible:outline-offset-2"
                >
                    กลับไปหน้าบริษัทผู้ประกอบการ
                </a>
            </div>

            <nav aria-label="กรองตามสถานะประกาศงาน" class="-mx-1 overflow-x-auto px-1 pb-1">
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
            {{-- Loading: Skeleton ตาราง --}}
            <div
                x-show="state === 'loading'"
                class="border-border bg-surface overflow-hidden rounded-xl border"
            >
                <p role="status" class="sr-only">กำลังโหลดรายการประกาศงาน…</p>
                <div aria-hidden="true" class="divide-border divide-y">
                    @for ($i = 0; $i < 5; $i++)
                        <div class="flex animate-pulse items-center gap-4 px-5 py-4">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="bg-muted h-4 w-1/3 rounded"></div>
                                <div class="bg-muted h-3 w-1/2 rounded"></div>
                            </div>
                            <div class="bg-muted hidden h-4 w-28 rounded sm:block"></div>
                            <div class="bg-muted h-6 w-20 rounded-full"></div>
                            <div class="bg-muted hidden h-6 w-24 rounded-full md:block"></div>
                            <div class="bg-muted h-9 w-28 rounded-md"></div>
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
                <p class="text-foreground font-semibold">โหลดรายการประกาศงานไม่สำเร็จ</p>
                <p class="text-muted-foreground text-sm" x-text="errorMessage"></p>
                <x-ui.button variant="outline" x-on:click="load()">ลองใหม่</x-ui.button>
            </div>

            {{-- Empty: ยังไม่มีประกาศงานในระบบเลย --}}
            <div x-show="state === 'ready' && postings.length === 0 && !hasFilters" x-cloak>
                <x-ui.empty-state title="ยังไม่มีประกาศรับสมัครงานในระบบ" icon="briefcase">
                    เมื่อผู้ประกอบการกดเผยแพร่ประกาศงาน ประกาศจะแสดงในหน้านี้ทันทีเพื่อให้ตรวจสอบย้อนหลังได้
                </x-ui.empty-state>
            </div>

            {{-- Empty: มีตัวกรองแต่ไม่พบรายการ --}}
            <div x-show="state === 'ready' && postings.length === 0 && hasFilters" x-cloak>
                <x-ui.empty-state title="ไม่พบประกาศงานที่ตรงกับเงื่อนไข" icon="search">
                    ลองเปลี่ยนแท็บสถานะ สถานะการนับเข้าสถิติ หรือคำค้นหา หรือล้างตัวกรองเพื่อดูประกาศทั้งหมด
                    <x-slot:actions>
                        <x-ui.button variant="outline" x-on:click="clearFilters()">
                            ล้างตัวกรอง</x-ui.button
                        >
                    </x-slot:actions>
                </x-ui.empty-state>
            </div>

            {{-- Ready: ตารางรายการประกาศงาน (แสดงข้อมูลจาก API ผ่าน x-text เท่านั้น) --}}
            <div
                x-show="state === 'ready' && postings.length > 0"
                x-cloak
                x-bind:aria-busy="refreshing ? 'true' : 'false'"
                x-bind:class="refreshing && 'pointer-events-none opacity-60'"
                class="space-y-4 transition-opacity"
            >
                <p class="text-muted-foreground text-sm" aria-live="polite">พบ <span class="tabular-nums" x-text="meta?.total ??
                        0"></span> ประกาศ</p>

                <div class="border-border bg-surface overflow-x-auto rounded-xl border shadow-sm">
                    <table class="w-full min-w-[880px] text-left text-sm">
                        <thead
                            class="bg-muted/60 text-muted-foreground border-border border-b text-xs font-semibold"
                        >
                            <tr>
                                <th scope="col" class="px-5 py-3.5">ประกาศงาน</th>
                                <th scope="col" class="px-4 py-3.5">บริษัท</th>
                                <th scope="col" class="px-4 py-3.5">สถานะ</th>
                                <th scope="col" class="px-4 py-3.5">การนับเข้าสถิติ</th>
                                <th scope="col" class="px-4 py-3.5">วันที่</th>
                                <th scope="col" class="px-5 py-3.5 text-right">การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-border divide-y">
                            <template x-for="posting in postings" :key="posting.id">
                                <tr class="hover:bg-muted/30 transition-colors">
                                    {{-- ชื่อประกาศ + ตำแหน่งงาน (คำดิบที่ผู้ประกอบการพิมพ์) --}}
                                    <td class="px-5 py-4 align-top">
                                        <p
                                            class="text-foreground font-semibold break-words"
                                            x-text="posting.title"
                                        ></p>
                                        <p class="text-muted-foreground mt-0.5 text-xs">
                                            ตำแหน่ง:
                                            <span
                                                class="text-foreground"
                                                x-text="posting.job_role.display_name"
                                            ></span>
                                        </p>
                                        <template x-if="canonicalHint(posting.job_role)">
                                            <p
                                                class="text-muted-foreground text-xs"
                                                x-text="canonicalHint(posting.job_role)"
                                            ></p>
                                        </template>
                                        <template x-if="posting.job_role.is_mapped === false">
                                            <x-ui.badge variant="warning" class="mt-1">
                                                <x-ui.icon name="alert" class="size-3.5" />
                                                ชื่อตำแหน่งใหม่ รอจัดกลุ่ม
                                            </x-ui.badge>
                                        </template>
                                        <p class="text-muted-foreground mt-1 text-xs">
                                            <span
                                                x-text="posting.employment_type?.label ?? '—'"
                                            ></span>
                                            ·
                                            <span x-text="posting.work_mode?.label ?? '—'"></span>
                                        </p>
                                    </td>

                                    {{-- บริษัท --}}
                                    <td class="px-4 py-4 align-top">
                                        <p
                                            class="text-foreground font-medium break-words"
                                            x-text="posting.company.name"
                                        ></p>
                                        <template x-if="isCompanySuspended(posting.company)">
                                            <x-ui.badge variant="danger" class="mt-1">
                                                บริษัทถูกระงับ</x-ui.badge
                                            >
                                        </template>
                                    </td>

                                    {{-- สถานะประกาศ --}}
                                    <td class="px-4 py-4 align-top">
                                        <div class="flex flex-wrap gap-1.5">
                                            <x-ui.badge
                                                variant-bind="statusBadgeVariant(posting.status)"
                                                x-text="statusLabel(posting.status)"
                                            />
                                            <template x-if="isExpiredPublished(posting)">
                                                <x-ui.badge variant="warning">หมดอายุ</x-ui.badge>
                                            </template>
                                        </div>
                                        <template
                                            x-if="
                                                posting.status.value === 'rejected' &&
                                                posting.rejection_reason
                                            "
                                        >
                                            <p class="text-danger mt-1 line-clamp-2 max-w-56 text-xs">
                                                เหตุผล:
                                                <span x-text="posting.rejection_reason"></span>
                                            </p>
                                        </template>
                                    </td>

                                    {{-- การนับเข้าสถิติ + จำนวนคำใหม่รอจัดกลุ่ม --}}
                                    <td class="px-4 py-4 align-top">
                                        <x-ui.badge
                                            variant-bind="statsBadgeVariant(posting)"
                                            x-text="statsLabel(posting)"
                                        />
                                        <p class="text-muted-foreground mt-1 text-xs tabular-nums">
                                            ทักษะ
                                            <span x-text="posting.skills_count ?? 0"></span>
                                            รายการ
                                            <template x-if="unmappedTermsCount(posting) > 0">
                                                <span class="text-foreground font-medium">
                                                    · คำใหม่
                                                    <span
                                                        x-text="unmappedTermsCount(posting)"
                                                    ></span>
                                                    คำ
                                                </span>
                                            </template>
                                        </p>
                                    </td>

                                    {{-- วันที่เผยแพร่ / หมดอายุ --}}
                                    <td
                                        class="text-muted-foreground px-4 py-4 align-top text-xs whitespace-nowrap"
                                    >
                                        <p>
                                            เผยแพร่:
                                            <span
                                                class="text-foreground"
                                                x-text="formatThaiDate(posting.approved_at)"
                                            ></span>
                                        </p>
                                        <p class="mt-0.5">
                                            หมดอายุ:
                                            <span
                                                class="text-foreground"
                                                x-text="formatThaiDate(posting.expires_at)"
                                            ></span>
                                        </p>
                                        <template x-if="posting.closed_at">
                                            <p class="mt-0.5">
                                                ปิดรับ:
                                                <span
                                                    class="text-foreground"
                                                    x-text="formatThaiDate(posting.closed_at)"
                                                ></span>
                                            </p>
                                        </template>
                                    </td>

                                    {{-- ปุ่มจัดการ (ถอดถอนได้เฉพาะ approved และ closed) --}}
                                    <td class="px-5 py-4 text-right align-top">
                                        <div
                                            class="inline-flex flex-wrap items-center justify-end gap-2"
                                        >
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                x-on:click="openDetail(posting)"
                                            >
                                                ดูรายละเอียด
                                            </x-ui.button>

                                            <template x-if="canReject(posting)">
                                                <x-ui.button
                                                    variant="danger"
                                                    size="sm"
                                                    x-on:click="openReject(posting)"
                                                >
                                                    <x-ui.icon name="ban" class="size-4" />
                                                    ถอดถอนประกาศ
                                                </x-ui.button>
                                            </template>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <nav
                    x-show="lastPage > 1"
                    aria-label="เลือกหน้ารายการประกาศงาน"
                    class="flex flex-wrap items-center justify-center gap-2 pt-2"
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

        {{-- Modal 1: ดูรายละเอียดประกาศงานครบทุกฟิลด์ (docs/api/admin.md ข้อ 3.2) --}}
        <x-ui.modal
            id="posting-detail-modal"
            title="รายละเอียดประกาศรับสมัครงาน"
            max-width="max-w-3xl"
            x-ref="detailDialog"
        >
            {{-- Loading --}}
            <div x-show="detailState === 'loading'" class="space-y-4 py-2">
                <p role="status" class="sr-only">กำลังโหลดรายละเอียดประกาศงาน…</p>
                <div aria-hidden="true" class="animate-pulse space-y-3">
                    <div class="bg-muted h-6 w-2/3 rounded"></div>
                    <div class="bg-muted h-4 w-1/2 rounded"></div>
                    <div class="grid grid-cols-2 gap-3">
                        <div class="bg-muted h-12 rounded"></div>
                        <div class="bg-muted h-12 rounded"></div>
                        <div class="bg-muted h-12 rounded"></div>
                        <div class="bg-muted h-12 rounded"></div>
                    </div>
                    <div class="bg-muted h-24 w-full rounded"></div>
                    <div class="bg-muted h-10 w-full rounded"></div>
                    <div class="bg-muted h-10 w-full rounded"></div>
                </div>
            </div>

            {{-- Error --}}
            <div
                x-show="detailState === 'error'"
                x-cloak
                role="alert"
                class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-lg border px-6 py-8 text-center"
            >
                <x-ui.icon name="alert" class="text-danger size-7" />
                <p class="text-foreground font-semibold">โหลดรายละเอียดประกาศงานไม่สำเร็จ</p>
                <p class="text-muted-foreground text-sm" x-text="detailErrorMessage"></p>
                <x-ui.button variant="outline" size="sm" x-on:click="retryDetail()">
                    ลองใหม่</x-ui.button
                >
            </div>

            {{-- Ready --}}
            <div x-show="detailState === 'ready' && selectedPosting" x-cloak class="space-y-5">
                {{-- หัวเรื่อง + ป้ายสถานะ --}}
                <div class="space-y-2">
                    <h2
                        class="text-foreground text-lg font-semibold break-words"
                        x-text="selectedPosting?.title"
                    ></h2>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.badge
                            variant-bind="statusBadgeVariant(selectedPosting?.status)"
                            x-text="statusLabel(selectedPosting?.status)"
                        />
                        <template x-if="isExpiredPublished(selectedPosting)">
                            <x-ui.badge variant="warning">หมดอายุ</x-ui.badge>
                        </template>
                        <x-ui.badge
                            variant-bind="statsBadgeVariant(selectedPosting)"
                            x-text="statsLabel(selectedPosting)"
                        />
                    </div>
                </div>

                {{-- เหตุผลที่ถูกถอดถอน --}}
                <template
                    x-if="
                        selectedPosting?.status?.value === 'rejected' &&
                        selectedPosting?.rejection_reason
                    "
                >
                    <div class="border-danger/25 bg-danger-soft rounded-lg border p-4 text-sm">
                        <div class="flex gap-2.5">
                            <x-ui.icon name="alert" class="text-danger mt-0.5 size-4 shrink-0" />
                            <div class="min-w-0 space-y-1">
                                <p class="text-danger font-semibold">เหตุผลที่ถอดถอนประกาศ</p>
                                <p
                                    class="text-foreground break-words whitespace-pre-line"
                                    x-text="selectedPosting?.rejection_reason"
                                ></p>
                                <p class="text-muted-foreground text-xs">
                                    ดำเนินการโดย
                                    <span
                                        x-text="selectedPosting?.reviewed_by_name || 'ผู้ดูแลระบบ'"
                                    ></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- เตือนคำใหม่ที่ยังไม่จัดกลุ่ม (is_mapped === false) --}}
                <template
                    x-if="selectedHasUnmapped && selectedPosting?.status?.value !== 'rejected'"
                >
                    <div class="border-warning/35 bg-warning-soft rounded-lg border p-4 text-sm">
                        <div class="flex gap-2.5">
                            <x-ui.icon
                                name="alert"
                                class="text-foreground mt-0.5 size-4 shrink-0"
                            />
                            <div class="min-w-0 space-y-1">
                                <p class="text-foreground font-semibold">มีคำใหม่ที่ยังไม่ได้จัดกลุ่ม</p>
                                <p class="text-foreground">ประกาศนี้แสดงบนหน้าเว็บตามปกติ แต่ยังไม่นับเข้าสถิติ จนกว่าผู้ดูแลระบบจะจัดกลุ่มคำใหม่ครบทุกคำ</p>
                                <ul class="text-foreground list-disc space-y-0.5 pl-5">
                                    <template x-if="selectedPosting?.job_role?.is_mapped === false">
                                        <li>
                                            ตำแหน่งงาน:
                                            <span
                                                class="font-medium"
                                                x-text="selectedPosting?.job_role?.display_name"
                                            ></span>
                                        </li>
                                    </template>
                                    <template x-for="skill in unmappedSkills" :key="skill.skill_id">
                                        <li>
                                            ทักษะ:
                                            <span
                                                class="font-medium"
                                                x-text="skill.display_name"
                                            ></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- ข้อมูลทั่วไป --}}
                <dl
                    class="border-border grid grid-cols-1 gap-4 border-t pt-4 text-sm sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-muted-foreground text-xs">บริษัท</dt>
                        <dd class="mt-0.5 space-y-1">
                            <p
                                class="text-foreground font-medium break-words"
                                x-text="selectedPosting?.company?.name"
                            ></p>
                            <p
                                class="text-muted-foreground text-xs break-all"
                                x-text="selectedPosting?.company?.contact_email || '—'"
                            ></p>
                            <x-ui.badge
                                variant-bind="isCompanySuspended(selectedPosting?.company) ? 'danger' : 'success'"
                                x-text="
                                    'บริษัท' + companyStatusLabel(selectedPosting?.company?.status)
                                "
                            />
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">ตำแหน่งงาน</dt>
                        <dd class="mt-0.5 space-y-1">
                            <p
                                class="text-foreground font-medium break-words"
                                x-text="selectedPosting?.job_role?.display_name"
                            ></p>
                            <template x-if="canonicalHint(selectedPosting?.job_role)">
                                <p
                                    class="text-muted-foreground text-xs"
                                    x-text="canonicalHint(selectedPosting?.job_role)"
                                ></p>
                            </template>
                            <template x-if="selectedPosting?.job_role?.is_mapped">
                                <p class="text-muted-foreground text-xs">
                                    หมวดหมู่:
                                    <span
                                        x-text="selectedPosting?.job_role?.category_name || '—'"
                                    ></span>
                                </p>
                            </template>
                            <template x-if="selectedPosting?.job_role?.is_mapped === false">
                                <x-ui.badge variant="warning">
                                    <x-ui.icon name="alert" class="size-3.5" />
                                    ชื่อตำแหน่งใหม่ รอจัดกลุ่ม
                                </x-ui.badge>
                            </template>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">ประเภทการจ้างงาน</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium"
                            x-text="selectedPosting?.employment_type?.label || '—'"
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">รูปแบบการทำงาน</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium"
                            x-text="selectedPosting?.work_mode?.label || '—'"
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">สถานที่ปฏิบัติงาน</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium break-words"
                            x-text="selectedPosting?.location || '—'"
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">เงินเดือน</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium tabular-nums"
                            x-text="
                                formatSalary(
                                    selectedPosting?.salary_min,
                                    selectedPosting?.salary_max
                                )
                            "
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">จำนวนที่รับ</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium tabular-nums"
                            x-text="
                                selectedPosting?.positions
                                    ? selectedPosting.positions + ' อัตรา'
                                    : '—'
                            "
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">วันที่สำคัญ</dt>
                        <dd class="text-foreground mt-0.5 space-y-0.5 text-xs">
                            <p>
                                สร้างเมื่อ:
                                <span
                                    class="font-medium"
                                    x-text="formatThaiDate(selectedPosting?.created_at)"
                                ></span>
                            </p>
                            <p>
                                เผยแพร่:
                                <span
                                    class="font-medium"
                                    x-text="formatThaiDate(selectedPosting?.approved_at)"
                                ></span>
                            </p>
                            <p>
                                หมดอายุ:
                                <span
                                    class="font-medium"
                                    x-text="formatThaiDate(selectedPosting?.expires_at)"
                                ></span>
                            </p>
                            <template x-if="selectedPosting?.closed_at">
                                <p>
                                    ปิดรับสมัคร:
                                    <span
                                        class="font-medium"
                                        x-text="formatThaiDate(selectedPosting?.closed_at)"
                                    ></span>
                                </p>
                            </template>
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-muted-foreground text-xs">รายละเอียดงาน</dt>
                        <dd
                            class="text-foreground mt-0.5 break-words whitespace-pre-line"
                            x-text="selectedPosting?.description || 'ไม่ได้ระบุรายละเอียดงาน'"
                        ></dd>
                    </div>
                </dl>

                {{-- ทักษะที่ต้องการพร้อมระดับ 1–5 --}}
                <section
                    class="border-border space-y-3 border-t pt-4"
                    aria-labelledby="posting-detail-skills-title"
                >
                    <h3
                        id="posting-detail-skills-title"
                        class="text-foreground text-sm font-semibold"
                    >
                        ทักษะที่ต้องการ
                        <span
                            class="text-muted-foreground font-normal tabular-nums"
                            x-text="'(' + (selectedPosting?.skills?.length ?? 0) + ' รายการ)'"
                        ></span>
                    </h3>

                    <p
                        x-show="(selectedPosting?.skills?.length ?? 0) === 0"
                        class="text-muted-foreground text-sm"
                    >ประกาศนี้ยังไม่ได้ระบุทักษะที่ต้องการ</p>

                    <ul
                        x-show="(selectedPosting?.skills?.length ?? 0) > 0"
                        class="divide-border divide-y"
                    >
                        <template
                            x-for="skill in selectedPosting?.skills ?? []"
                            :key="skill.skill_id"
                        >
                            <li
                                class="flex flex-col gap-2 py-3 sm:flex-row sm:items-center sm:justify-between"
                            >
                                <div class="min-w-0 space-y-1">
                                    <p
                                        class="text-foreground font-medium break-words"
                                        x-text="skill.display_name"
                                    ></p>
                                    <template x-if="canonicalHint(skill)">
                                        <p
                                            class="text-muted-foreground text-xs"
                                            x-text="canonicalHint(skill)"
                                        ></p>
                                    </template>
                                    <div class="flex flex-wrap gap-1.5">
                                        <x-ui.badge
                                            variant-bind="skill.is_required ? 'primary' : 'neutral'"
                                            x-text="skill.is_required ? 'จำเป็น' : 'ไม่บังคับ'"
                                        />
                                        <template x-if="!skill.is_mapped">
                                            <x-ui.badge variant="warning">
                                                <x-ui.icon name="alert" class="size-3.5" />
                                                คำใหม่ รอจัดกลุ่ม
                                            </x-ui.badge>
                                        </template>
                                    </div>
                                </div>
                                <p class="flex shrink-0 items-center gap-2 text-sm sm:max-w-64 sm:text-right">
                                    <span
                                        aria-hidden="true"
                                        x-bind:class="levelColorClass(skill.required_level)"
                                        class="border-border size-3.5 shrink-0 rounded-sm border"
                                    ></span>
                                    <span
                                        class="text-foreground"
                                        x-text="
                                            skill.required_level?.label ||
                                            levelShortLabel(skill.required_level)
                                        "
                                    ></span>
                                </p>
                            </li>
                        </template>
                    </ul>
                </section>
            </div>

            <x-slot:footer>
                <x-ui.button variant="outline" x-on:click="closeDetail()">ปิด</x-ui.button>

                <template x-if="detailState === 'ready' && canReject(selectedPosting)">
                    <x-ui.button variant="danger" x-on:click="openRejectFromDetail()">
                        <x-ui.icon name="ban" class="size-4" />
                        ถอดถอนประกาศ
                    </x-ui.button>
                </template>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal 2: ยืนยันถอดถอนประกาศ (บังคับกรอกเหตุผล + คำเตือนผลกระทบ) --}}
        <x-ui.modal
            id="posting-reject-modal"
            title="ยืนยันถอดถอนประกาศงาน?"
            x-ref="rejectDialog"
            x-on:cancel="rejecting && $event.preventDefault()"
        >
            <form
                id="posting-reject-form"
                novalidate
                x-on:submit.prevent="confirmReject()"
                class="space-y-4"
            >
                <div class="space-y-1">
                    <p
                        class="text-foreground font-semibold break-words"
                        x-text="rejectTarget?.title"
                    ></p>
                    <p class="text-muted-foreground text-xs break-words">
                        <span x-text="rejectTarget?.company?.name"></span>
                        ·
                        <span x-text="statusLabel(rejectTarget?.status)"></span>
                    </p>
                </div>

                <div
                    class="border-danger/25 bg-danger-soft flex gap-3 rounded-lg border p-3.5 text-sm"
                >
                    <x-ui.icon name="alert" class="text-danger mt-0.5 size-5 shrink-0" />
                    <div class="min-w-0 space-y-1">
                        <p class="text-danger font-semibold">ผลกระทบที่จะเกิดขึ้นทันที</p>
                        <ul
                            class="text-foreground list-disc space-y-1 pl-4 text-xs leading-relaxed"
                        >
                            <li>ประกาศนี้จะถูกนำออกจากหน้าเว็บไซต์ทันที ผู้ใช้งานจะไม่เห็นประกาศนี้อีก</li>
                            <li>
                                ประกาศนี้จะถูก<strong>ตัดออกจากสถิติความต้องการทักษะทันที</strong>
                                <span
                                    x-text="
                                        rejectTarget?.is_counted_in_stats
                                            ? '(ตอนนี้นับเข้าสถิติอยู่ ตัวเลขในหน้าสถิติและหน้าแรกจะเปลี่ยนตาม)'
                                            : '(ตอนนี้ยังไม่ได้นับเข้าสถิติ และจะไม่ถูกนับอีก)'
                                    "
                                ></span>
                            </li>
                            <template x-if="rejectTarget?.status?.value === 'closed'">
                                <li>
                                    แม้ประกาศจะปิดรับสมัครแล้ว แต่ข้อมูลยังนับอยู่ในสถิติ การถอดถอนจะตัดข้อมูลนี้ออก
                                </li>
                            </template>
                            <li>ระบบผู้ดูแลไม่มีปุ่มยกเลิกการถอดถอน กรุณาตรวจสอบให้แน่ใจก่อนยืนยัน</li>
                        </ul>
                    </div>
                </div>

                <x-ui.textarea
                    id="reject-posting-reason"
                    name="rejection_reason"
                    label="เหตุผลในการถอดถอนประกาศ"
                    placeholder="เช่น เนื้อหาประกาศไม่เกี่ยวข้องกับการรับสมัครงานจริง หรือมีข้อมูลติดต่อที่น่าสงสัย"
                    rows="4"
                    maxlength="1000"
                    :required="true"
                    x-model="rejectForm.rejection_reason"
                    error-bind="rejectErrors.rejection_reason"
                />
                <p class="text-muted-foreground -mt-2 text-right text-xs tabular-nums">
                    <span x-text="rejectForm.rejection_reason.length"></span>
                    /
                    <span x-text="maxReasonLength"></span>
                    ตัวอักษร
                </p>
            </form>

            <x-slot:footer>
                <x-ui.button
                    variant="outline"
                    x-bind:disabled="rejecting"
                    x-on:click="closeReject()"
                >
                    ยกเลิก</x-ui.button
                >
                <x-ui.button
                    variant="danger"
                    type="submit"
                    form="posting-reject-form"
                    loading="rejecting"
                >
                    ยืนยันถอดถอนประกาศ
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-layouts.dashboard>
