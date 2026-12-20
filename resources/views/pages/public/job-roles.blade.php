{{--
    หน้าสาธารณะ: สำรวจทักษะที่ตลาดต้องการตามกลุ่มตำแหน่งงาน (docs/api/job-roles.md)
    Logic ทั้งหมดอยู่ใน resources/js/components/jobRolesExplorer.js — ข้อมูลจาก API แสดงผ่าน x-text เท่านั้น
--}}
<x-layouts.app title="สำรวจทักษะตามกลุ่มตำแหน่งงาน — IT-Job-Path">
    <div
        x-data="jobRolesExplorer"
        class="mx-auto max-w-7xl space-y-8 px-4 py-8 sm:px-6 lg:px-8 lg:py-12"
    >
        {{-- ===== ส่วนหัว + คำอธิบายสเกล 1–5 ===== --}}
        <header class="space-y-4">
            <div>
                <h1 class="text-foreground text-2xl font-bold tracking-tight sm:text-3xl">
                    สำรวจทักษะที่ตลาดต้องการ ตามกลุ่มตำแหน่งงาน
                </h1>
                <p class="text-muted-foreground mt-2 max-w-3xl text-sm sm:text-base">สรุปจากประกาศงานที่ผ่านการตรวจสอบโดยผู้ดูแลระบบแล้ว ว่าแต่ละตำแหน่งต้องการทักษะอะไร และต้องการในระดับความเชี่ยวชาญเท่าไร โดยใช้สเกล 1–5 เดียวกันทุกสายอาชีพ</p>
            </div>

            <section
                aria-labelledby="level-scale-heading"
                class="border-border bg-surface rounded-xl border p-4"
            >
                <h2 id="level-scale-heading" class="text-foreground text-sm font-semibold">
                    สเกลระดับความเชี่ยวชาญ
                </h2>
                <ol class="mt-3 grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
                    <template x-for="level in levelLegend" :key="level.value">
                        <li class="flex items-center gap-2 text-sm">
                            <span
                                class="size-3 shrink-0 rounded-sm"
                                x-bind:class="level.colorClass"
                                aria-hidden="true"
                            ></span>
                            <span class="text-foreground" x-text="level.label"></span>
                        </li>
                    </template>
                </ol>
            </section>
        </header>

        {{-- ===== แถบค้นหาและตัวกรองสายงาน ===== --}}
        <div class="space-y-4">
            <form role="search" x-on:submit.prevent class="max-w-md">
                <label for="job-role-search" class="text-foreground text-sm font-medium"
                    >ค้นหาชื่อตำแหน่งงาน</label
                >
                <div class="relative mt-1.5">
                    <x-ui.icon
                        name="search"
                        class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                    />
                    <input
                        id="job-role-search"
                        type="search"
                        x-model="q"
                        x-on:input="onSearchInput()"
                        placeholder="เช่น Backend, นักบัญชี"
                        autocomplete="off"
                        class="border-input bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border py-2 pr-3 pl-9 text-sm focus-visible:outline-2 focus-visible:outline-offset-1"
                    />
                </div>
            </form>

            <nav aria-label="กรองตามสายงาน" class="-mx-1 overflow-x-auto px-1 pb-1">
                <ul class="flex min-w-max gap-2">
                    <li>
                        <button
                            type="button"
                            x-on:click="selectCategory('')"
                            x-bind:aria-pressed="category === '' ? 'true' : 'false'"
                            x-bind:class="
                                category === ''
                                    ? 'bg-primary text-primary-foreground border-primary'
                                    : 'bg-surface text-foreground border-border hover:bg-muted'
                            "
                            class="focus-visible:outline-ring min-h-10 cursor-pointer rounded-full border px-4 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                        >
                            ทั้งหมด
                        </button>
                    </li>
                    <template x-for="item in categories" :key="item.slug">
                        <li>
                            <button
                                type="button"
                                x-on:click="selectCategory(item.slug)"
                                x-bind:aria-pressed="category === item.slug ? 'true' : 'false'"
                                x-bind:class="
                                    category === item.slug
                                        ? 'bg-primary text-primary-foreground border-primary'
                                        : 'bg-surface text-foreground border-border hover:bg-muted'
                                "
                                x-text="item.name"
                                class="focus-visible:outline-ring min-h-10 cursor-pointer rounded-full border px-4 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            ></button>
                        </li>
                    </template>
                </ul>
            </nav>
        </div>

        <div class="grid items-start gap-6 lg:grid-cols-12">
            {{-- ===== ซ้าย: รายชื่อกลุ่มตำแหน่งงาน ===== --}}
            <section
                aria-labelledby="roles-heading"
                class="space-y-3 lg:sticky lg:top-24 lg:col-span-4"
            >
                <div class="flex items-baseline justify-between gap-2">
                    <h2 id="roles-heading" class="text-foreground text-base font-semibold">
                        กลุ่มตำแหน่งงาน
                    </h2>
                    <p
                        x-show="rolesState === 'ready'"
                        x-cloak
                        aria-live="polite"
                        class="text-muted-foreground text-xs"
                    >แสดง <span x-text="filteredRoles.length"></span> จาก <span x-text="jobRoles.length"></span> ตำแหน่ง</p>
                </div>

                {{-- Loading --}}
                <div x-show="rolesState === 'loading'">
                    <p role="status" class="sr-only">กำลังโหลดรายชื่อกลุ่มตำแหน่งงาน…</p>
                    <ul aria-hidden="true" class="space-y-2">
                        @for ($i = 0; $i < 5; $i++)
                            <li
                                class="border-border bg-surface animate-pulse rounded-lg border p-4"
                            >
                                <div class="bg-muted h-4 w-2/3 rounded"></div>
                                <div class="bg-muted mt-2 h-3 w-1/2 rounded"></div>
                            </li>
                        @endfor
                    </ul>
                </div>

                {{-- Error --}}
                <div
                    x-show="rolesState === 'error'"
                    x-cloak
                    role="alert"
                    class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-4 py-8 text-center"
                >
                    <x-ui.icon name="alert" class="text-danger size-6" />
                    <p class="text-foreground text-sm font-semibold">โหลดรายชื่อกลุ่มตำแหน่งงานไม่สำเร็จ</p>
                    <p class="text-muted-foreground text-sm" x-text="rolesErrorMessage"></p>
                    <x-ui.button variant="outline" size="sm" x-on:click="loadRoles()">
                        ลองใหม่</x-ui.button
                    >
                </div>

                {{-- Empty: ยังไม่มีตำแหน่งงานเลย --}}
                <div x-show="rolesState === 'ready' && jobRoles.length === 0" x-cloak>
                    <x-ui.empty-state title="ยังไม่มีกลุ่มตำแหน่งงานที่เปิดแสดงสถิติ" icon="briefcase">
                        กลับมาตรวจสอบอีกครั้งเมื่อมีประกาศงานที่ผ่านการอนุมัติ
                    </x-ui.empty-state>
                </div>

                {{-- Empty: ไม่พบตำแหน่งที่ตรงคำค้น/สายงาน --}}
                <div
                    x-show="
                        rolesState === 'ready' && jobRoles.length > 0 && filteredRoles.length === 0
                    "
                    x-cloak
                >
                    <x-ui.empty-state title="ไม่พบกลุ่มตำแหน่งงานที่ตรงกับตัวกรอง" icon="search">
                        ลองเปลี่ยนคำค้นหาหรือสายงาน
                        <x-slot:actions>
                            <x-ui.button variant="outline" size="sm" x-on:click="clearFilters()">
                                ล้างตัวกรอง
                            </x-ui.button>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </div>

                {{-- Ready --}}
                <ul
                    x-show="rolesState === 'ready' && filteredRoles.length > 0"
                    x-cloak
                    class="space-y-2 lg:max-h-[65vh] lg:overflow-y-auto lg:pr-1"
                >
                    <template x-for="role in filteredRoles" :key="role.slug">
                        <li>
                            <button
                                type="button"
                                x-on:click="selectRole(role.slug)"
                                x-bind:aria-pressed="selectedSlug === role.slug ? 'true' : 'false'"
                                x-bind:class="
                                    selectedSlug === role.slug
                                        ? 'border-primary bg-secondary'
                                        : 'border-border bg-surface hover:bg-muted'
                                "
                                class="focus-visible:outline-ring flex w-full cursor-pointer items-start justify-between gap-3 rounded-lg border p-4 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                <span class="min-w-0">
                                    <span
                                        class="text-foreground block font-medium break-words"
                                        x-text="role.name"
                                    ></span>
                                    <span
                                        class="text-muted-foreground mt-0.5 block text-xs"
                                        x-text="role.category?.name"
                                    ></span>
                                </span>
                                <span
                                    class="bg-muted text-muted-foreground shrink-0 rounded-full px-2.5 py-0.5 text-xs font-medium tabular-nums"
                                    x-text="formatNumber(role.total_approved_postings) + ' ประกาศ'"
                                ></span>
                            </button>
                        </li>
                    </template>
                </ul>
            </section>

            {{-- ===== ขวา: แผงสรุปความต้องการทักษะ ===== --}}
            <section
                x-ref="summaryPanel"
                aria-labelledby="summary-heading"
                x-bind:aria-busy="summaryState === 'loading' ? 'true' : 'false'"
                class="scroll-mt-24 space-y-4 lg:col-span-8"
            >
                <div class="border-border bg-surface rounded-xl border p-5 shadow-sm sm:p-6">
                    <div
                        x-show="rolesState === 'loading'"
                        aria-hidden="true"
                        class="animate-pulse space-y-3"
                    >
                        <div class="bg-muted h-6 w-1/2 rounded"></div>
                        <div class="bg-muted h-4 w-3/4 rounded"></div>
                    </div>

                    <div x-show="rolesState !== 'loading'" x-cloak class="space-y-4">
                        <div>
                            <h2
                                id="summary-heading"
                                class="text-foreground text-xl font-semibold break-words"
                                x-text="
                                    selectedSlug
                                        ? selectedRoleName || 'ไม่พบกลุ่มตำแหน่งงาน'
                                        : 'สรุปความต้องการทักษะ'
                                "
                            ></h2>
                            <p
                                x-show="selectedRole?.category"
                                class="text-muted-foreground mt-0.5 text-sm"
                                x-text="selectedRole?.category?.name"
                            ></p>
                            <p
                                x-show="selectedRole?.description"
                                class="text-foreground mt-3 text-sm whitespace-pre-line"
                                x-text="selectedRole?.description"
                            ></p>
                        </div>

                        <div
                            class="border-border flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-end sm:justify-between"
                        >
                            <div>
                                <p class="text-muted-foreground text-xs">จำนวนประกาศที่นำมาวิเคราะห์</p>
                                <p class="text-foreground text-2xl font-semibold tabular-nums" aria-live="polite">
                                    <span
                                        x-text="
                                            summaryState === 'ready'
                                                ? formatNumber(summary?.total_postings)
                                                : '—'
                                        "
                                    ></span>
                                    <span class="text-muted-foreground text-sm font-normal"
                                        >ประกาศ</span
                                    >
                                </p>
                            </div>

                            <div
                                role="group"
                                aria-label="ช่วงเวลาที่ใช้วิเคราะห์"
                                class="flex flex-wrap gap-2"
                            >
                                <template x-for="option in periodOptions" :key="option.value">
                                    <button
                                        type="button"
                                        x-on:click="selectPeriod(option.value)"
                                        x-bind:aria-pressed="
                                            period === option.value ? 'true' : 'false'
                                        "
                                        x-bind:disabled="!selectedSlug"
                                        x-bind:class="
                                            period === option.value
                                                ? 'bg-primary text-primary-foreground border-primary'
                                                : 'bg-surface text-foreground border-border hover:bg-muted'
                                        "
                                        x-text="option.label"
                                        class="focus-visible:outline-ring min-h-9 cursor-pointer rounded-md border px-3 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    ></button>
                                </template>
                            </div>
                        </div>

                        <p class="text-muted-foreground flex items-start gap-1.5 text-xs" aria-live="polite">
                            <x-ui.icon name="clock" class="mt-px size-3.5" />
                            <span>
                                <span
                                    class="text-foreground font-medium"
                                    x-text="currentPeriod.label + ':'"
                                ></span>
                                <span x-text="currentPeriod.hint"></span>
                                — ช่วง “6 เดือนเต็มล่าสุด” และ “12 เดือนเต็มล่าสุด” ไม่รวมเดือนปัจจุบัน
                            </span>
                        </p>
                    </div>
                </div>

                {{-- Idle: ยังไม่ได้เลือกตำแหน่ง --}}
                <div x-show="rolesState === 'ready' && summaryState === 'idle'" x-cloak>
                    <x-ui.empty-state title="เลือกกลุ่มตำแหน่งงาน" icon="briefcase">
                        เลือกตำแหน่งจากรายการเพื่อดูทักษะที่ตลาดต้องการ
                    </x-ui.empty-state>
                </div>

                {{-- Loading --}}
                <div x-show="rolesState === 'loading' || summaryState === 'loading'">
                    <p role="status" class="sr-only">กำลังโหลดสรุปทักษะ…</p>
                    <ul aria-hidden="true" class="space-y-3">
                        @for ($i = 0; $i < 3; $i++)
                            <li
                                class="border-border bg-surface animate-pulse rounded-xl border p-5"
                            >
                                <div class="flex justify-between gap-4">
                                    <div class="bg-muted h-5 w-1/3 rounded"></div>
                                    <div class="bg-muted h-5 w-24 rounded-full"></div>
                                </div>
                                <div class="bg-muted mt-4 h-2 w-full rounded-full"></div>
                                <div class="bg-muted mt-4 h-3 w-full rounded-full"></div>
                                <div class="bg-muted mt-2 h-3 w-2/3 rounded"></div>
                            </li>
                        @endfor
                    </ul>
                </div>

                {{-- Error (404 / 422 / เครือข่าย) --}}
                <div
                    x-show="summaryState === 'error'"
                    x-cloak
                    role="alert"
                    class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-6 py-10 text-center"
                >
                    <x-ui.icon name="alert" class="text-danger size-7" />
                    <p class="text-foreground font-semibold">โหลดสรุปทักษะไม่สำเร็จ</p>
                    <p
                        class="text-muted-foreground max-w-md text-sm"
                        x-text="summaryError.message"
                    ></p>
                    <x-ui.button variant="outline" size="sm" x-on:click="loadSummary()">
                        ลองใหม่</x-ui.button
                    >
                </div>

                {{-- Empty: ยังไม่มีสถิติในช่วงเวลาที่เลือก --}}
                <div x-show="isSummaryEmpty" x-cloak>
                    <x-ui.empty-state title="ยังไม่มีข้อมูลสถิติในช่วงเวลานี้" icon="inbox">
                        ตำแหน่งนี้ยังไม่มีประกาศงานที่ผ่านการอนุมัติในช่วงเวลาที่เลือก
                        <x-slot:actions>
                            <template x-if="period !== 'all'">
                                <x-ui.button
                                    variant="outline"
                                    size="sm"
                                    x-on:click="selectPeriod('all')"
                                >
                                    ดูข้อมูลทั้งหมด
                                </x-ui.button>
                            </template>
                        </x-slot:actions>
                    </x-ui.empty-state>
                </div>

                {{-- Ready: การ์ดทักษะ (เรียงตาม posting_count มาก→น้อย จาก API) --}}
                <div x-show="summaryState === 'ready' && !isSummaryEmpty" x-cloak class="space-y-3">
                    <h3 class="text-foreground text-base font-semibold">
                        ทักษะที่ตลาดต้องการ
                        <span class="text-muted-foreground text-sm font-normal">
                            (<span x-text="summary?.skills?.length ?? 0"></span> ทักษะ)
                        </span>
                    </h3>

                    <ol class="space-y-3">
                        <template
                            x-for="(skill, index) in summary?.skills ?? []"
                            :key="skill.skill_id ?? skill.slug"
                        >
                            <li
                                class="border-border bg-surface rounded-xl border p-4 shadow-sm sm:p-5"
                            >
                                <article
                                    x-bind:aria-labelledby="'skill-name-' + index"
                                    class="space-y-4"
                                >
                                    <div
                                        class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between"
                                    >
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span
                                                class="bg-muted text-muted-foreground inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums"
                                                aria-hidden="true"
                                                x-text="index + 1"
                                            ></span>
                                            <div class="min-w-0">
                                                <h4
                                                    x-bind:id="'skill-name-' + index"
                                                    class="text-foreground font-semibold break-words"
                                                    x-text="skill.name"
                                                ></h4>
                                                <p
                                                    class="text-muted-foreground text-xs"
                                                    x-text="skill.category_name"
                                                ></p>
                                            </div>
                                        </div>
                                        <div
                                            class="flex shrink-0 flex-col items-start gap-1 sm:items-end"
                                        >
                                            <span class="text-muted-foreground text-xs"
                                                >ระดับมัธยฐานที่ต้องการ</span
                                            >
                                            <x-ui.badge
                                                variant="primary"
                                                x-text="skill.median_level?.label"
                                            />
                                        </div>
                                    </div>

                                    {{-- อัตราความต้องการ --}}
                                    <div>
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-x-3 text-sm"
                                        >
                                            <span class="text-muted-foreground"
                                                >อัตราความต้องการ</span
                                            >
                                            <span>
                                                <span
                                                    class="text-foreground font-semibold tabular-nums"
                                                    x-text="demandLabel(skill)"
                                                ></span>
                                                <span
                                                    class="text-muted-foreground text-xs"
                                                    x-text="'(' + postingRatioLabel(skill) + ')'"
                                                ></span>
                                            </span>
                                        </div>
                                        <div
                                            class="bg-muted mt-1.5 h-3 overflow-hidden rounded-full"
                                            aria-hidden="true"
                                        >
                                            <div
                                                class="bg-success h-full rounded-full transition-[width] duration-500"
                                                x-bind:style="{ width: demandWidth(skill) }"
                                            ></div>
                                        </div>
                                    </div>

                                    {{-- การกระจายระดับ 1–5: แท่งสะสม + ตัวเลขใต้แท่ง --}}
                                    <div>
                                        <p class="text-muted-foreground text-sm">การกระจายระดับความเชี่ยวชาญที่ต้องการ</p>
                                        <div
                                            role="img"
                                            x-bind:aria-label="
                                                'การกระจายระดับ: ' + distributionLabel(skill)
                                            "
                                            class="bg-muted mt-1.5 flex h-3 gap-0.5 overflow-hidden rounded-full"
                                        >
                                            <template
                                                x-for="segment in levelSegments(skill)"
                                                :key="segment.level"
                                            >
                                                <div
                                                    x-show="segment.count > 0"
                                                    x-bind:class="segment.colorClass"
                                                    x-bind:style="{ width: segment.width }"
                                                    x-bind:title="
                                                        segment.label +
                                                        ': ' +
                                                        formatNumber(segment.count) +
                                                        ' ประกาศ'
                                                    "
                                                    class="h-full transition-[width] duration-500"
                                                ></div>
                                            </template>
                                        </div>
                                        <ul
                                            class="mt-2 grid grid-cols-5 gap-1 text-xs"
                                            aria-hidden="true"
                                        >
                                            <template
                                                x-for="segment in levelSegments(skill)"
                                                :key="segment.level"
                                            >
                                                <li
                                                    class="flex flex-col items-center gap-0.5 sm:flex-row sm:justify-center sm:gap-1.5"
                                                >
                                                    <span class="flex items-center gap-1">
                                                        <span
                                                            class="size-2.5 shrink-0 rounded-sm"
                                                            x-bind:class="segment.colorClass"
                                                        ></span>
                                                        <span
                                                            class="text-muted-foreground"
                                                            x-text="'ระดับ ' + segment.level"
                                                        ></span>
                                                    </span>
                                                    <span
                                                        class="text-foreground font-semibold tabular-nums"
                                                        x-text="formatNumber(segment.count)"
                                                    ></span>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                </article>
                            </li>
                        </template>
                    </ol>
                </div>
            </section>
        </div>
    </div>
</x-layouts.app>
