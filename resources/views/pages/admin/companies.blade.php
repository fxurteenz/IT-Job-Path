<x-layouts.dashboard
    title="จัดการบริษัทผู้ประกอบการ — IT-Job-Path"
    heading="บริษัทผู้ประกอบการ"
    portal="admin"
>
    <div
        x-data="adminCompanies({
            jobPostingsUrl: {{ Js::from(route('admin.job-postings')) }},
        })"
        class="space-y-6"
    >
        {{-- คำอธิบายหน้าจอ --}}
        <div>
            <p class="text-muted-foreground text-sm">ดูแลบัญชีบริษัทผู้ประกอบการแบบ Post-Moderation ตรวจสอบรายละเอียด ระงับบริษัทที่ผิดกติกา และปลดระงับกลับสู่สถานะใช้งานปกติได้</p>
        </div>

        {{-- ตัวกรอง: ค้นหา + แท็บสถานะ 3 แท็บ (ตัวเลขจาก meta.status_counts) --}}
        <div class="space-y-4">
            <form role="search" x-on:submit.prevent="applySearch()" class="max-w-md">
                <label for="admin-company-search" class="sr-only">ค้นหาบริษัทผู้ประกอบการ</label>
                <div class="relative">
                    <x-ui.icon
                        name="search"
                        class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                    />
                    <input
                        id="admin-company-search"
                        type="search"
                        x-model="searchInput"
                        x-on:input="onSearchInput()"
                        placeholder="ค้นหาชื่อบริษัท, เลขผู้เสียภาษี หรืออีเมลผู้ติดต่อ"
                        autocomplete="off"
                        class="border-border bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border py-2 pr-3 pl-9 text-sm focus-visible:outline-2 focus-visible:outline-offset-2"
                    />
                </div>
            </form>

            <nav aria-label="กรองตามสถานะบริษัท" class="-mx-1 overflow-x-auto px-1 pb-1">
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
                <p role="status" class="sr-only">กำลังโหลดรายการบริษัท…</p>
                <div aria-hidden="true" class="divide-border divide-y">
                    @for ($i = 0; $i < 5; $i++)
                        <div class="flex animate-pulse items-center gap-4 px-5 py-4">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="bg-muted h-4 w-1/3 rounded"></div>
                                <div class="bg-muted h-3 w-1/2 rounded"></div>
                            </div>
                            <div class="bg-muted hidden h-4 w-24 rounded sm:block"></div>
                            <div class="bg-muted h-6 w-20 rounded-full"></div>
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
                <p class="text-foreground font-semibold">โหลดรายการบริษัทไม่สำเร็จ</p>
                <p class="text-muted-foreground text-sm" x-text="errorMessage"></p>
                <x-ui.button variant="outline" x-on:click="load()">ลองใหม่</x-ui.button>
            </div>

            {{-- Empty: ยังไม่มีบริษัทในระบบเลย --}}
            <div x-show="state === 'ready' && companies.length === 0 && !hasFilters" x-cloak>
                <x-ui.empty-state title="ยังไม่มีบริษัทผู้ประกอบการในระบบ" icon="building">
                    เมื่อมีผู้ประกอบการสมัครสมาชิกเข้ามา ข้อมูลบริษัทจะแสดงในหน้านี้ทันที
                </x-ui.empty-state>
            </div>

            {{-- Empty: มีตัวกรองแต่ไม่พบรายการ --}}
            <div x-show="state === 'ready' && companies.length === 0 && hasFilters" x-cloak>
                <x-ui.empty-state title="ไม่พบบริษัทที่ตรงกับเงื่อนไข" icon="search">
                    ลองเปลี่ยนแท็บสถานะหรือคำค้นหา หรือล้างตัวกรองเพื่อดูบริษัททั้งหมด
                    <x-slot:actions>
                        <x-ui.button variant="outline" x-on:click="clearFilters()">
                            ล้างตัวกรอง
                        </x-ui.button>
                    </x-slot:actions>
                </x-ui.empty-state>
            </div>

            {{-- Ready: ตารางรายการบริษัท (แสดงข้อมูลจาก API ผ่าน x-text เท่านั้น) --}}
            <div
                x-show="state === 'ready' && companies.length > 0"
                x-cloak
                x-bind:aria-busy="refreshing ? 'true' : 'false'"
                x-bind:class="refreshing && 'pointer-events-none opacity-60'"
                class="space-y-4 transition-opacity"
            >
                <p class="text-muted-foreground text-sm" aria-live="polite">พบ <span class="tabular-nums" x-text="meta?.total ??
                        0"></span> บริษัท</p>

                <div class="border-border bg-surface overflow-x-auto rounded-xl border shadow-sm">
                    <table class="w-full min-w-[760px] text-left text-sm">
                        <thead
                            class="bg-muted/60 text-muted-foreground border-border border-b text-xs font-semibold"
                        >
                            <tr>
                                <th scope="col" class="px-5 py-3.5">บริษัท</th>
                                <th scope="col" class="px-4 py-3.5">ผู้ติดต่อ</th>
                                <th scope="col" class="px-4 py-3.5 text-center">ประกาศงาน</th>
                                <th scope="col" class="px-4 py-3.5">สถานะ</th>
                                <th scope="col" class="px-4 py-3.5">วันที่สมัคร</th>
                                <th scope="col" class="px-5 py-3.5 text-right">การจัดการ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-border divide-y">
                            <template x-for="company in companies" :key="company.id">
                                <tr class="hover:bg-muted/30 transition-colors">
                                    {{-- ชื่อบริษัท --}}
                                    <td class="px-5 py-4 align-top">
                                        <p
                                            class="text-foreground font-semibold break-words"
                                            x-text="company.name"
                                        ></p>
                                        <template x-if="safeWebsiteUrl(company.website)">
                                            <a
                                                href="#"
                                                x-bind:href="safeWebsiteUrl(company.website)"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                x-text="company.website"
                                                class="text-primary mt-0.5 inline-block text-xs hover:underline"
                                            ></a>
                                        </template>
                                        <template
                                            x-if="
                                                company.status.value === 'rejected' &&
                                                company.rejection_reason
                                            "
                                        >
                                            <p class="text-danger mt-1 line-clamp-1 text-xs">
                                                เหตุผล:
                                                <span x-text="company.rejection_reason"></span>
                                            </p>
                                        </template>
                                    </td>

                                    {{-- ผู้ติดต่อ --}}
                                    <td class="px-4 py-4 align-top">
                                        <p
                                            class="text-foreground font-medium"
                                            x-text="company.contact_name || '—'"
                                        ></p>
                                        <p
                                            class="text-muted-foreground text-xs"
                                            x-text="company.contact_email || '—'"
                                        ></p>
                                        <template x-if="company.contact_phone">
                                            <p
                                                class="text-muted-foreground text-xs"
                                                x-text="company.contact_phone"
                                            ></p>
                                        </template>
                                    </td>

                                    {{-- จำนวนประกาศ (เผยแพร่อยู่ / ทั้งหมดที่ไม่รวม draft) --}}
                                    <td class="px-4 py-4 text-center align-top tabular-nums">
                                        <p class="text-foreground font-semibold">
                                            <span
                                                x-text="company.published_postings_count ?? 0"
                                            ></span>
                                            <span class="text-muted-foreground font-normal">
                                                /
                                                <span
                                                    x-text="company.total_postings_count ?? 0"
                                                ></span>
                                            </span>
                                        </p>
                                        <p class="text-muted-foreground text-xs">เปิดอยู่ / ทั้งหมด</p>
                                    </td>

                                    {{-- สถานะ --}}
                                    <td class="px-4 py-4 align-top">
                                        <x-ui.badge
                                            variant-bind="statusBadgeVariant(company.status.value)"
                                            x-text="statusLabel(company.status)"
                                        />
                                    </td>

                                    {{-- วันที่สมัคร --}}
                                    <td
                                        class="text-muted-foreground px-4 py-4 align-top text-xs whitespace-nowrap"
                                    >
                                        <span x-text="formatThaiDate(company.created_at)"></span>
                                    </td>

                                    {{-- ปุ่มจัดการ --}}
                                    <td class="px-5 py-4 text-right align-top">
                                        <div
                                            class="inline-flex flex-wrap items-center justify-end gap-2"
                                        >
                                            <x-ui.button
                                                variant="outline"
                                                size="sm"
                                                x-on:click="openDetail(company)"
                                            >
                                                ดูรายละเอียด
                                            </x-ui.button>

                                            <template x-if="company.status.value === 'approved'">
                                                <x-ui.button
                                                    variant="danger"
                                                    size="sm"
                                                    x-on:click="openSuspend(company)"
                                                >
                                                    <x-ui.icon name="ban" class="size-4" />
                                                    ระงับบริษัท
                                                </x-ui.button>
                                            </template>

                                            <template x-if="company.status.value === 'rejected'">
                                                <x-ui.button
                                                    variant="secondary"
                                                    size="sm"
                                                    x-on:click="openRestore(company)"
                                                >
                                                    <x-ui.icon name="check-circle" class="size-4" />
                                                    ปลดระงับ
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
                    aria-label="เลือกหน้ารายการบริษัท"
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

        {{-- Modal 1: ดูรายละเอียดบริษัท --}}
        <x-ui.modal
            id="company-detail-modal"
            title="รายละเอียดบริษัทผู้ประกอบการ"
            max-width="max-w-2xl"
            x-ref="detailDialog"
        >
            {{-- Loading --}}
            <div x-show="detailState === 'loading'" class="space-y-4 py-2">
                <p role="status" class="sr-only">กำลังโหลดรายละเอียดบริษัท…</p>
                <div aria-hidden="true" class="animate-pulse space-y-3">
                    <div class="bg-muted h-6 w-2/3 rounded"></div>
                    <div class="bg-muted h-4 w-1/2 rounded"></div>
                    <div class="bg-muted h-20 w-full rounded"></div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="bg-muted h-16 rounded"></div>
                        <div class="bg-muted h-16 rounded"></div>
                        <div class="bg-muted h-16 rounded"></div>
                    </div>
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
                <p class="text-foreground font-semibold">โหลดรายละเอียดบริษัทไม่สำเร็จ</p>
                <p class="text-muted-foreground text-sm" x-text="detailErrorMessage"></p>
                <x-ui.button variant="outline" size="sm" x-on:click="retryDetail()">
                    ลองใหม่
                </x-ui.button>
            </div>

            {{-- Ready --}}
            <div x-show="detailState === 'ready' && selectedCompany" x-cloak class="space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0 space-y-1">
                        <h2
                            class="text-foreground text-lg font-semibold break-words"
                            x-text="selectedCompany?.name"
                        ></h2>
                        <p class="text-muted-foreground text-xs">
                            สมัครเมื่อ
                            <span x-text="formatThaiDate(selectedCompany?.created_at)"></span>
                        </p>
                    </div>
                    <x-ui.badge
                        variant-bind="statusBadgeVariant(selectedCompany?.status?.value)"
                        x-text="statusLabel(selectedCompany?.status)"
                    />
                </div>

                {{-- แสดงเหตุผลกรณีถูกระงับ --}}
                <template
                    x-if="
                        selectedCompany?.status?.value === 'rejected' &&
                        selectedCompany?.rejection_reason
                    "
                >
                    <div class="border-danger/25 bg-danger-soft rounded-lg border p-4 text-sm">
                        <div class="flex gap-2.5">
                            <x-ui.icon name="alert" class="text-danger mt-0.5 size-4" />
                            <div class="min-w-0 space-y-1">
                                <p class="text-danger font-semibold">เหตุผลที่ระงับบริษัท</p>
                                <p
                                    class="text-foreground break-words whitespace-pre-line"
                                    x-text="selectedCompany?.rejection_reason"
                                ></p>
                                <p class="text-muted-foreground text-xs">
                                    ดำเนินการโดย
                                    <span
                                        x-text="selectedCompany?.reviewed_by_name || 'ผู้ดูแลระบบ'"
                                    ></span>
                                    ·
                                    <span
                                        x-text="formatThaiDate(selectedCompany?.reviewed_at)"
                                    ></span>
                                </p>
                            </div>
                        </div>
                    </div>
                </template>

                {{-- ข้อมูลทั่วไปและข้อมูลติดต่อ --}}
                <dl
                    class="border-border grid grid-cols-1 gap-4 border-t pt-4 text-sm sm:grid-cols-2"
                >
                    <div>
                        <dt class="text-muted-foreground text-xs">เลขประจำตัวผู้เสียภาษี</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium tabular-nums"
                            x-text="selectedCompany?.tax_id || '—'"
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">เว็บไซต์</dt>
                        <dd class="mt-0.5">
                            <template x-if="safeWebsiteUrl(selectedCompany?.website)">
                                <a
                                    href="#"
                                    x-bind:href="safeWebsiteUrl(selectedCompany?.website)"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    x-text="selectedCompany?.website"
                                    class="text-primary font-medium break-all hover:underline"
                                ></a>
                            </template>
                            <template x-if="!safeWebsiteUrl(selectedCompany?.website)">
                                <span class="text-muted-foreground">—</span>
                            </template>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">ผู้ติดต่อ</dt>
                        <dd
                            class="text-foreground mt-0.5 font-medium"
                            x-text="selectedCompany?.contact_user?.name || '—'"
                        ></dd>
                    </div>
                    <div>
                        <dt class="text-muted-foreground text-xs">อีเมล / โทรศัพท์</dt>
                        <dd class="text-foreground mt-0.5 space-y-0.5">
                            <p
                                class="font-medium break-all"
                                x-text="selectedCompany?.contact_user?.email || '—'"
                            ></p>
                            <p
                                class="text-muted-foreground text-xs"
                                x-text="selectedCompany?.contact_phone || '—'"
                            ></p>
                        </dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-muted-foreground text-xs">รายละเอียดบริษัท</dt>
                        <dd
                            class="text-foreground mt-0.5 break-words whitespace-pre-line"
                            x-text="selectedCompany?.description || 'ไม่ได้ระบุรายละเอียดเพิ่มเติม'"
                        ></dd>
                    </div>
                </dl>

                {{-- สรุปประกาศงาน --}}
                <div class="border-border space-y-3 border-t pt-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-foreground text-sm font-semibold">
                            สรุปประกาศงาน (ไม่รวมฉบับร่าง)
                        </h3>
                        <template
                            x-if="selectedCompany && totalPostingsCountFor(selectedCompany) > 0"
                        >
                            <a
                                href="#"
                                x-bind:href="companyPostingsUrl(selectedCompany.id)"
                                class="text-primary text-xs font-medium hover:underline"
                            >
                                ดูประกาศงานของบริษัทนี้ →
                            </a>
                        </template>
                    </div>

                    <div class="grid grid-cols-3 gap-3 text-center">
                        <div class="border-border bg-muted/40 rounded-lg border px-3 py-3">
                            <p
                                class="text-success text-xl font-bold tabular-nums"
                                x-text="
                                    selectedCompany?.postings_summary?.published_postings_count ?? 0
                                "
                            ></p>
                            <p class="text-muted-foreground mt-0.5 text-xs">เผยแพร่อยู่</p>
                        </div>
                        <div class="border-border bg-muted/40 rounded-lg border px-3 py-3">
                            <p
                                class="text-foreground text-xl font-bold tabular-nums"
                                x-text="
                                    selectedCompany?.postings_summary?.closed_postings_count ?? 0
                                "
                            ></p>
                            <p class="text-muted-foreground mt-0.5 text-xs">ปิดรับสมัคร</p>
                        </div>
                        <div class="border-border bg-muted/40 rounded-lg border px-3 py-3">
                            <p
                                class="text-danger text-xl font-bold tabular-nums"
                                x-text="
                                    selectedCompany?.postings_summary?.rejected_postings_count ?? 0
                                "
                            ></p>
                            <p class="text-muted-foreground mt-0.5 text-xs">ถูกถอดถอน</p>
                        </div>
                    </div>
                </div>
            </div>

            <x-slot:footer>
                <x-ui.button variant="outline" x-on:click="closeDetail()">ปิด</x-ui.button>

                <template
                    x-if="detailState === 'ready' && selectedCompany?.status?.value === 'approved'"
                >
                    <x-ui.button variant="danger" x-on:click="openSuspendFromDetail()">
                        <x-ui.icon name="ban" class="size-4" />
                        ระงับบริษัท
                    </x-ui.button>
                </template>

                <template
                    x-if="detailState === 'ready' && selectedCompany?.status?.value === 'rejected'"
                >
                    <x-ui.button variant="secondary" x-on:click="openRestoreFromDetail()">
                        <x-ui.icon name="check-circle" class="size-4" />
                        ปลดระงับ
                    </x-ui.button>
                </template>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal 2: ยืนยันระงับบริษัท (บังคับกรอกเหตุผล + คำเตือนผลกระทบ) --}}
        <x-ui.modal
            id="company-suspend-modal"
            title="ยืนยันระงับการใช้งานบริษัท?"
            x-ref="suspendDialog"
            x-on:cancel="suspending && $event.preventDefault()"
        >
            <form
                id="company-suspend-form"
                novalidate
                x-on:submit.prevent="confirmSuspend()"
                class="space-y-4"
            >
                <p
                    class="text-foreground font-semibold break-words"
                    x-text="suspendTarget?.name"
                ></p>

                <div
                    class="border-danger/25 bg-danger-soft flex gap-3 rounded-lg border p-3.5 text-sm"
                >
                    <x-ui.icon name="alert" class="text-danger mt-0.5 size-5" />
                    <div class="min-w-0 space-y-1">
                        <p class="text-danger font-semibold">ผลกระทบที่จะเกิดขึ้นทันที</p>
                        <ul
                            class="text-foreground list-disc space-y-1 pl-4 text-xs leading-relaxed"
                        >
                            <li>
                                จะถอดถอนประกาศงานที่เปิดอยู่จำนวน
                                <strong
                                    class="text-danger tabular-nums"
                                    x-text="publishedCountFor(suspendTarget)"
                                ></strong>
                                รายการออกจากหน้าเว็บไซต์ทันที
                            </li>
                            <li>
                                ประกาศงาน<strong>ทั้งหมด</strong>ของบริษัทนี้ (รวมถึงประกาศที่ปิดรับสมัครแล้ว)
                                จะถูกตัดออกจากสถิติความต้องการทักษะทันที
                            </li>
                            <li>ผู้ประกอบการจะไม่สามารถสร้างหรือเผยแพร่ประกาศใหม่ได้จนกว่าจะปลดระงับ</li>
                        </ul>
                    </div>
                </div>

                <x-ui.textarea
                    id="suspend-rejection-reason"
                    name="rejection_reason"
                    label="เหตุผลในการระงับบริษัท"
                    placeholder="เช่น ตรวจพบข้อมูลบริษัทไม่ถูกต้องหรือมีการลงประกาศสแปมซ้ำหลายรายการ"
                    rows="4"
                    maxlength="1000"
                    :required="true"
                    x-model="suspendForm.rejection_reason"
                    error-bind="suspendErrors.rejection_reason"
                />
                <p class="text-muted-foreground -mt-2 text-right text-xs tabular-nums">
                    <span x-text="suspendForm.rejection_reason.length"></span> /
                    <span x-text="maxReasonLength"></span> ตัวอักษร
                </p>
            </form>

            <x-slot:footer>
                <x-ui.button
                    variant="outline"
                    x-bind:disabled="suspending"
                    x-on:click="closeSuspend()"
                >
                    ยกเลิก
                </x-ui.button>
                <x-ui.button
                    variant="danger"
                    type="submit"
                    form="company-suspend-form"
                    loading="suspending"
                >
                    ยืนยันระงับบริษัท
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>

        {{-- Modal 3: ยืนยันปลดระงับบริษัท --}}
        <x-ui.modal
            id="company-restore-modal"
            title="ยืนยันปลดระงับการใช้งานบริษัท?"
            x-ref="restoreDialog"
            x-on:cancel="restoring && $event.preventDefault()"
        >
            <div class="space-y-3 text-sm">
                <p
                    class="text-foreground font-semibold break-words"
                    x-text="restoreTarget?.name"
                ></p>

                <template x-if="restoreTarget?.rejection_reason">
                    <div class="border-border bg-muted/50 rounded-lg border p-3">
                        <p class="text-muted-foreground text-xs font-medium">เหตุผลที่เคยถูกระงับ</p>
                        <p
                            class="text-foreground mt-1 text-xs break-words whitespace-pre-line"
                            x-text="restoreTarget?.rejection_reason"
                        ></p>
                    </div>
                </template>

                <p class="text-muted-foreground text-xs leading-relaxed">เมื่อปลดระงับแล้ว บริษัทจะกลับมาใช้งานปกติและสร้างประกาศใหม่ได้ทันที (ส่วนประกาศที่เคยถูกถอดถอนไปก่อนหน้า ผู้ประกอบการต้องตรวจสอบและกดเผยแพร่ใหม่ด้วยตนเอง)</p>
            </div>

            <x-slot:footer>
                <x-ui.button
                    variant="outline"
                    x-bind:disabled="restoring"
                    x-on:click="closeRestore()"
                >
                    ยกเลิก
                </x-ui.button>
                <x-ui.button variant="primary" loading="restoring" x-on:click="confirmRestore()">
                    ยืนยันปลดระงับ
                </x-ui.button>
            </x-slot:footer>
        </x-ui.modal>
    </div>
</x-layouts.dashboard>
