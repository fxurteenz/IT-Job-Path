{{--
    ฟอร์มกลางสร้าง / แก้ไข / คัดลอกประกาศงาน (Post-Moderation + Accessible Combobox สำหรับตำแหน่งงานและทักษะ)
    ต้องอยู่ภายใน x-data="employerJobPostingForm(...)" ของหน้า create / edit
--}}
@php
    $cardClasses = 'border-border bg-surface rounded-xl border p-5 shadow-sm sm:p-6';
@endphp

<div class="space-y-6">
    {{-- Loading: Skeleton 3 Section --}}
    <div x-show="pageState === 'loading'" class="space-y-6">
        <p role="status" class="sr-only">กำลังโหลดข้อมูลฟอร์ม…</p>
        @for ($i = 0; $i < 3; $i++)
            <div aria-hidden="true" class="{{ $cardClasses }} animate-pulse">
                <div class="bg-muted h-5 w-48 rounded"></div>
                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="bg-muted h-12 rounded-md"></div>
                    <div class="bg-muted h-12 rounded-md"></div>
                    <div class="bg-muted h-24 rounded-md sm:col-span-2"></div>
                </div>
            </div>
        @endfor
    </div>

    {{-- Error: โหลดข้อมูลไม่สำเร็จ / ไม่พบประกาศ --}}
    <div
        x-show="pageState === 'error'"
        x-cloak
        role="alert"
        class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-6 py-12 text-center"
    >
        <x-ui.icon name="alert" class="text-danger size-8" />
        <p class="text-foreground font-semibold" x-text="errorMessage"></p>
        <div class="mt-2 flex flex-wrap items-center justify-center gap-3">
            <x-ui.button variant="outline" x-show="errorStatus !== 404" x-on:click="load()">
                ลองใหม่
            </x-ui.button>
            <x-ui.button
                variant="outline"
                href="#"
                x-show="isCopyMode"
                x-bind:href="blankCreateUrl"
            >
                สร้างประกาศใหม่แบบว่าง
            </x-ui.button>
            <x-ui.button variant="ghost" href="#" x-bind:href="listUrl">กลับหน้ารายการ</x-ui.button>
        </div>
    </div>

    {{-- บล็อก: บริษัทถูกระงับการใช้งาน --}}
    <div
        x-show="pageState === 'ready' && blockedReason === 'company_rejected'"
        x-cloak
        role="alert"
        class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-6 py-12 text-center"
    >
        <x-ui.icon name="alert" class="text-danger size-8" />
        <p class="text-foreground font-semibold">ไม่สามารถสร้างหรือแก้ไขประกาศงานได้</p>
        <p class="text-muted-foreground max-w-md text-sm">บัญชีบริษัทของคุณถูกระงับการใช้งาน จึงดูและลบประกาศเดิมได้เท่านั้น</p>
        <x-ui.button variant="outline" href="#" x-bind:href="listUrl">
            กลับหน้ารายการประกาศ
        </x-ui.button>
    </div>

    {{-- บล็อก: ประกาศปิดรับสมัครแล้ว (โหมดแก้ไข) --}}
    <div
        x-show="pageState === 'ready' && blockedReason === 'closed'"
        x-cloak
        role="status"
        class="border-border bg-surface flex flex-col items-center gap-3 rounded-xl border px-6 py-12 text-center"
    >
        <span
            class="bg-muted text-muted-foreground inline-flex size-12 items-center justify-center rounded-full"
        >
            <x-ui.icon name="clock" class="size-6" />
        </span>
        <p class="text-foreground font-semibold">ประกาศนี้ปิดรับสมัครแล้ว จึงแก้ไขไม่ได้</p>
        <p class="text-muted-foreground max-w-md text-sm break-words" x-text="original?.title"></p>
        <p class="text-muted-foreground max-w-md text-sm">หากต้องการเปิดรับสมัครตำแหน่งเดิมอีกครั้ง ให้คัดลอกเป็นประกาศใหม่</p>
        <div class="mt-2 flex flex-wrap items-center justify-center gap-3">
            <x-ui.button href="#" x-bind:href="copyFromUrl()">คัดลอกสร้างประกาศใหม่</x-ui.button>
            <x-ui.button variant="outline" href="#" x-bind:href="listUrl">กลับหน้ารายการ</x-ui.button>
        </div>
    </div>

    {{-- ฟอร์ม --}}
    <form
        x-show="pageState === 'ready' && !blockedReason"
        x-cloak
        novalidate
        x-on:submit.prevent="requestSave('save_draft')"
        x-on:input="markDirty($event)"
        x-on:change="markDirty($event)"
        class="space-y-6"
    >
        {{-- แถบแจ้งเตือนด้านบนฟอร์ม --}}
        <div class="space-y-3">
            <div
                x-show="isCopyMode"
                role="status"
                class="border-border bg-secondary text-secondary-foreground flex items-start gap-3 rounded-lg border p-4 text-sm"
            >
                <x-ui.icon name="briefcase" class="mt-0.5 size-4" />
                <p>คัดลอกข้อมูลจากประกาศเดิมแล้ว กรุณาตรวจสอบรายละเอียดและกำหนดวันหมดเขตรับสมัครใหม่</p>
            </div>

            <div
                x-show="
                    mode === 'edit' &&
                    original?.status?.value === 'rejected' &&
                    original?.rejection_reason
                "
                class="border-danger/25 bg-danger-soft flex items-start gap-3 rounded-lg border p-4 text-sm"
            >
                <x-ui.icon name="alert" class="text-danger mt-0.5 size-4" />
                <div class="min-w-0">
                    <p class="text-danger font-semibold">เหตุผลที่ผู้ดูแลระบบถอดถอนประกาศ</p>
                    <p
                        class="text-foreground mt-1 break-words whitespace-pre-line"
                        x-text="original?.rejection_reason"
                    ></p>
                </div>
            </div>

            <div
                x-show="isEditingApproved"
                role="status"
                class="border-border bg-secondary/60 text-foreground flex items-start gap-3 rounded-lg border p-4 text-sm"
            >
                <x-ui.icon name="check-circle" class="text-success mt-0.5 size-4" />
                <div>
                    <p class="font-semibold">ประกาศนี้กำลังเผยแพร่อยู่บนหน้าเว็บไซต์</p>
                    <p class="text-muted-foreground mt-1">กด “เผยแพร่ประกาศงาน” เพื่ออัปเดตข้อมูลบนหน้าเว็บทันที หรือกด “บันทึกฉบับร่าง” หากต้องการซ่อนประกาศชั่วคราว</p>
                    <p
                        x-show="original?.is_counted_in_stats === false"
                        class="text-muted-foreground mt-1"
                    >หมายเหตุ: ประกาศนี้มีคำศัพท์ใหม่ที่อยู่ระหว่างรอผู้ดูแลระบบจัดหมวดเข้าสู่ข้อมูลสถิติ</p>
                </div>
            </div>

            <div
                x-show="isUnavailableJobRoleSelected || unavailableSkillCount > 0"
                role="status"
                class="border-warning/35 bg-warning-soft flex items-start gap-3 rounded-lg border p-4 text-sm"
            >
                <x-ui.icon name="alert" class="text-warning mt-0.5 size-4" />
                <p class="text-foreground">ข้อมูลบางรายการถูกผู้ดูแลระบบปิดใช้งานแล้ว กรุณาเปลี่ยนชื่อตำแหน่งงานหรือนำทักษะที่มีป้าย “ปิดใช้งานแล้ว” ออกก่อนบันทึก</p>
            </div>
        </div>

        {{-- ===== Section 1: ข้อมูลตำแหน่งงาน ===== --}}
        <section aria-labelledby="section-job-heading" class="{{ $cardClasses }}">
            <header class="mb-6">
                <h2 id="section-job-heading" class="text-foreground text-lg font-semibold">
                    1. ข้อมูลตำแหน่งงานและรายละเอียด
                </h2>
                <p class="text-muted-foreground mt-1 text-sm">ช่องที่มีเครื่องหมาย * ต้องกรอกทุกครั้ง</p>
            </header>

            <div class="grid gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-ui.input
                        id="title"
                        label="หัวข้อ"
                        required
                        maxlength="255"
                        placeholder="เช่น Junior Backend Developer (PHP/Laravel)"
                        x-model="form.title"
                        error-bind="errors.title"
                    />
                </div>

                {{-- Combobox พิมพ์ค้นหา/เพิ่มกลุ่มตำแหน่งงานใหม่ --}}
                <div
                    class="flex flex-col gap-1.5 sm:col-span-2"
                    x-on:click.outside="jobRoleOpen && closeJobRoleListbox()"
                >
                    <label for="job_role_combobox" class="text-foreground text-sm font-medium">
                        ชื่อตำแหน่งงาน
                        <span class="text-danger" aria-hidden="true">*</span>
                    </label>

                    <div class="relative">
                        <x-ui.icon
                            name="search"
                            class="text-muted-foreground pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2"
                        />
                        <input
                            id="job_role_combobox"
                            type="text"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-haspopup="listbox"
                            aria-controls="job-role-listbox"
                            aria-describedby="job_role-hint job_role-error"
                            x-bind:aria-expanded="jobRoleOpen ? 'true' : 'false'"
                            x-bind:aria-activedescendant="jobRoleActiveDescendant"
                            x-bind:aria-invalid="
                                jobRoleError || isUnavailableJobRoleSelected ? 'true' : null
                            "
                            x-model="jobRoleQuery"
                            x-on:focus="openJobRoleListbox()"
                            x-on:input="onJobRoleInput()"
                            x-on:keydown="onJobRoleKeydown($event)"
                            maxlength="255"
                            autocomplete="off"
                            placeholder="พิมพ์ค้นหาตำแหน่งงาน หรือพิมพ์ชื่อตำแหน่งงานใหม่…"
                            class="border-input bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring aria-[invalid=true]:border-danger min-h-12 w-full rounded-md border py-2.5 pr-10 pl-10 text-base focus-visible:outline-2 focus-visible:outline-offset-1"
                        />
                        <button
                            type="button"
                            x-show="jobRoleQuery.length > 0 || jobRoleSelection !== null"
                            x-cloak
                            x-on:click="clearJobRoleSelection()"
                            aria-label="ล้างชื่อตำแหน่งงานที่เลือก"
                            class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring absolute top-1/2 right-2 inline-flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md focus-visible:outline-2"
                        >
                            <x-ui.icon name="close" class="size-4" />
                        </button>

                        {{-- รายการตัวเลือกตำแหน่งงาน (Listbox) --}}
                        <ul
                            id="job-role-listbox"
                            role="listbox"
                            aria-label="ตัวเลือกชื่อตำแหน่งงาน"
                            x-show="jobRoleOpen && jobRoleTotalItems > 0"
                            x-cloak
                            class="border-border bg-surface divide-border absolute z-30 mt-1 max-h-72 w-full divide-y overflow-y-auto rounded-lg border shadow-lg"
                        >
                            <template
                                x-for="(opt, optIndex) in filteredJobRoleOptions"
                                :key="opt.key"
                            >
                                <li
                                    role="option"
                                    x-bind:id="'job-role-opt-' + optIndex"
                                    x-bind:aria-selected="
                                        jobRoleSelection?.id === opt.id ? 'true' : 'false'
                                    "
                                    x-on:mouseenter="jobRoleActiveIndex = optIndex"
                                    x-on:mousedown.prevent="selectJobRoleOption(opt)"
                                    x-bind:class="
                                        jobRoleActiveIndex === optIndex
                                            ? 'bg-secondary text-secondary-foreground'
                                            : 'text-foreground hover:bg-muted'
                                    "
                                    class="flex cursor-pointer items-center justify-between gap-3 px-3.5 py-2.5 text-sm"
                                >
                                    <div class="min-w-0">
                                        <p
                                            class="font-medium break-words"
                                            x-text="opt.display_label"
                                        ></p>
                                        <p
                                            class="text-muted-foreground text-xs"
                                            x-show="opt.category_name"
                                            x-text="opt.category_name"
                                        ></p>
                                    </div>
                                    <x-ui.badge
                                        variant="primary"
                                        x-show="jobRoleSelection?.id === opt.id"
                                    >
                                        เลือกอยู่
                                    </x-ui.badge>
                                </li>
                            </template>

                            <template x-if="canCreateCustomJobRole">
                                <li
                                    id="job-role-opt-custom"
                                    role="option"
                                    aria-selected="false"
                                    x-on:mouseenter="
                                        jobRoleActiveIndex = filteredJobRoleOptions.length
                                    "
                                    x-on:mousedown.prevent="selectCustomJobRole()"
                                    x-bind:class="
                                        jobRoleActiveIndex === filteredJobRoleOptions.length
                                            ? 'bg-secondary text-secondary-foreground'
                                            : 'text-primary hover:bg-muted'
                                    "
                                    class="cursor-pointer px-3.5 py-3 text-sm font-medium"
                                >
                                    <span x-text="customJobRoleOptionLabel"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    {{-- สรุปค่าตำแหน่งงานที่เลือกอยู่ --}}
                    <div
                        x-show="jobRoleSelection !== null"
                        x-cloak
                        class="flex flex-wrap items-center gap-2 text-xs"
                    >
                        <template
                            x-if="
                                jobRoleSelection &&
                                jobRoleSelection.is_available &&
                                jobRoleSelection.is_mapped
                            "
                        >
                            <p class="text-muted-foreground">
                                เลือกแล้ว:
                                <span
                                    class="text-foreground font-medium"
                                    x-text="selectedJobRoleLabel"
                                ></span>
                            </p>
                        </template>

                        <template
                            x-if="
                                jobRoleSelection &&
                                jobRoleSelection.is_available &&
                                !jobRoleSelection.is_mapped
                            "
                        >
                            <p class="text-muted-foreground flex flex-wrap items-center gap-1.5">
                                <x-ui.badge variant="neutral">รายการใหม่</x-ui.badge>
                                <span
                                    class="text-foreground font-medium"
                                    x-text="jobRoleSelection.name"
                                ></span>
                                <span>(ประกาศเผยแพร่ได้ทันที และรอผู้ดูแลจัดหมวดเข้าสถิติ)</span>
                            </p>
                        </template>

                        <template x-if="isUnavailableJobRoleSelected">
                            <p class="text-danger font-medium">ชื่อตำแหน่งงานนี้ถูกปิดใช้งานแล้ว กรุณาเลือกหรือพิมพ์ชื่อตำแหน่งงานใหม่</p>
                        </template>
                    </div>

                    <p id="job_role-hint" class="text-muted-foreground text-xs">เลือกจากรายการแนะนำ หรือพิมพ์ชื่อตำแหน่งงานใหม่หากยังไม่มีในระบบ</p>

                    <p
                        id="job_role-error"
                        role="alert"
                        class="text-danger text-xs font-medium"
                        x-show="jobRoleError"
                        x-text="jobRoleError"
                        x-cloak
                    ></p>
                </div>

                <x-ui.select
                    id="employment_type"
                    label="รูปแบบการจ้างงาน"
                    required
                    x-model="form.employment_type"
                    error-bind="errors.employment_type"
                >
                    <option value="">เลือกรูปแบบการจ้างงาน</option>
                    <template x-for="option in employmentTypeOptions" :key="option.value">
                        <option
                            x-bind:value="option.value"
                            x-bind:selected="form.employment_type === option.value"
                            x-text="option.label"
                        ></option>
                    </template>
                </x-ui.select>

                <x-ui.select
                    id="work_mode"
                    label="รูปแบบสถานที่ทำงาน"
                    required
                    x-model="form.work_mode"
                    error-bind="errors.work_mode"
                >
                    <option value="">เลือกรูปแบบสถานที่ทำงาน</option>
                    <template x-for="option in workModeOptions" :key="option.value">
                        <option
                            x-bind:value="option.value"
                            x-bind:selected="form.work_mode === option.value"
                            x-text="option.label"
                        ></option>
                    </template>
                </x-ui.select>

                <x-ui.input
                    id="positions"
                    type="number"
                    label="จำนวนอัตราที่เปิดรับ"
                    required
                    min="1"
                    max="999"
                    step="1"
                    inputmode="numeric"
                    x-model="form.positions"
                    error-bind="errors.positions"
                />

                <div class="sm:col-span-2">
                    <x-ui.textarea
                        id="description"
                        label="รายละเอียดงาน"
                        required
                        rows="10"
                        maxlength="10000"
                        hint="ระบุหน้าที่ความรับผิดชอบ คุณสมบัติ สวัสดิการ และช่องทางติดต่อหรือวิธีสมัครงาน"
                        x-model="form.description"
                        error-bind="errors.description"
                    />
                    <p
                        class="text-muted-foreground mt-1.5 text-right text-xs tabular-nums"
                        x-bind:class="
                            descriptionLength >= descriptionMaxLength && 'text-danger font-medium'
                        "
                    >
                        <span x-text="descriptionLength.toLocaleString('th-TH')"></span>
                        / {{ number_format(10000) }} ตัวอักษร
                    </p>
                </div>
            </div>
        </section>

        {{-- ===== Section 2: ค่าตอบแทน สถานที่ และกำหนดรับสมัคร ===== --}}
        <section aria-labelledby="section-salary-heading" class="{{ $cardClasses }}">
            <header class="mb-6">
                <h2 id="section-salary-heading" class="text-foreground text-lg font-semibold">
                    2. ค่าตอบแทน สถานที่ และกำหนดรับสมัคร
                </h2>
                <p class="text-muted-foreground mt-1 text-sm">เงินเดือนกรอกเฉพาะขั้นต่ำ เฉพาะขั้นสูง เป็นช่วง หรือเว้นว่างทั้งคู่ (= เงินเดือนตามตกลง) ก็ได้</p>
            </header>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input
                    id="salary_min"
                    type="number"
                    label="เงินเดือนขั้นต่ำ (บาท/เดือน)"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    placeholder="เช่น 25000"
                    x-model="form.salary_min"
                    error-bind="errors.salary_min"
                />
                <x-ui.input
                    id="salary_max"
                    type="number"
                    label="เงินเดือนขั้นสูง (บาท/เดือน)"
                    min="0"
                    step="1"
                    inputmode="numeric"
                    placeholder="เช่น 35000"
                    x-model="form.salary_max"
                    error-bind="errors.salary_max"
                />

                <p
                    class="bg-muted text-foreground rounded-md px-3.5 py-2.5 text-sm sm:col-span-2"
                    aria-live="polite"
                >
                    <span class="text-muted-foreground">แสดงบนประกาศเป็น:</span>
                    <span class="font-medium" x-text="salaryPreview"></span>
                </p>

                <x-ui.input
                    id="location"
                    label="สถานที่ปฏิบัติงาน"
                    maxlength="255"
                    placeholder="เช่น อาคาร A ชั้น 5 ถนนพระราม 9 กรุงเทพฯ"
                    x-model="form.location"
                    error-bind="errors.location"
                />
                <x-ui.input
                    id="expires_at"
                    type="date"
                    label="วันหมดเขตรับสมัคร"
                    hint="เว้นว่างได้หากไม่กำหนด — ปิดรับเวลา 23:59 น. ของวันที่เลือก"
                    x-model="form.expires_at"
                    error-bind="errors.expires_at"
                />
            </div>
        </section>

        {{-- ===== Section 3: ทักษะที่ต้องการและระดับความเชี่ยวชาญ ===== --}}
        <section
            id="skills"
            tabindex="-1"
            aria-labelledby="section-skills-heading"
            aria-describedby="skills-error"
            class="{{ $cardClasses }} focus-visible:outline-ring focus-visible:outline-2"
        >
            <header class="mb-5 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h2 id="section-skills-heading" class="text-foreground text-lg font-semibold">
                        3. ทักษะที่ต้องการและระดับความเชี่ยวชาญ
                    </h2>
                    <p class="text-muted-foreground mt-1 text-sm">ก่อนเผยแพร่ประกาศงานต้องมีอย่างน้อย 1 ทักษะ และเป็น “ทักษะจำเป็น” อย่างน้อย 1 รายการ</p>
                </div>
                <p class="text-muted-foreground shrink-0 text-sm" aria-live="polite">
                    เลือกแล้ว
                    <span
                        class="text-foreground font-semibold tabular-nums"
                        x-text="selectedSkills.length + ' / ' + maxSkills"
                    ></span>
                    · ทักษะจำเป็น
                    <span
                        class="text-foreground font-semibold tabular-nums"
                        x-text="requiredSkillCount"
                    ></span>
                </p>
            </header>

            <p
                id="skills-error"
                role="alert"
                x-show="errors.skills"
                x-text="errors.skills"
                x-cloak
                class="border-danger/25 bg-danger-soft text-danger mb-5 rounded-md border px-3.5 py-2.5 text-sm font-medium"
            ></p>

            {{-- ปุ่มสไตล์ Dropdown เปิด Modal เลือกทักษะแบบ 3 ขั้นตอน --}}
            <div class="mb-5 space-y-2.5">
                <button
                    id="skill-picker-trigger"
                    type="button"
                    aria-haspopup="dialog"
                    aria-controls="skill-wizard-modal"
                    x-on:click="openSkillWizardModal()"
                    x-bind:aria-invalid="errors.skills ? 'true' : null"
                    class="border-input bg-surface hover:border-primary/60 hover:bg-muted/40 focus-visible:outline-ring aria-[invalid=true]:border-danger flex min-h-12 w-full cursor-pointer items-center justify-between gap-3 rounded-lg border px-4 py-2.5 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-1"
                >
                    <span
                        class="text-muted-foreground flex min-w-0 items-center gap-2.5 text-sm sm:text-base"
                    >
                        <x-ui.icon name="search" class="text-muted-foreground size-4 shrink-0" />
                        <span class="truncate">เลือกหมวดหมู่ ค้นหา หรือเพิ่มทักษะที่ต้องการ...</span>
                    </span>
                    <span class="flex shrink-0 items-center gap-2.5">
                        <span
                            class="border-border bg-secondary text-secondary-foreground inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium tabular-nums"
                            x-text="skillCategories.length + ' หมวดหมู่'"
                        ></span>
                        <x-ui.icon name="chevron-down" class="text-muted-foreground size-4" />
                    </span>
                </button>

                <p
                    x-show="selectedSkills.length > 0 && requiredSkillCount === 0 && !errors.skills"
                    x-cloak
                    role="status"
                    class="border-warning/35 bg-warning-soft text-foreground rounded-md border px-3.5 py-2 text-xs"
                >ยังไม่มีรายการที่กำหนดเป็น “ทักษะจำเป็น” กรุณากำหนดอย่างน้อย 1 รายการก่อนเผยแพร่ประกาศงาน</p>
            </div>

            {{-- การ์ดแสดงทักษะที่เลือกแบบ 3-Column Grid (Read-Only) พร้อมการ์ด "+ เพิ่มทักษะใหม่" --}}
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="(item, index) in selectedSkills" :key="item.uid">
                    <article
                        x-bind:id="'skill-row-' + index"
                        tabindex="-1"
                        x-bind:class="
                            skillRowErrors(index).length > 0 || !item.is_available
                                ? 'border-danger bg-danger-soft/40'
                                : 'border-border bg-surface'
                        "
                        class="focus-visible:outline-ring flex flex-col justify-between rounded-xl border p-4 shadow-xs focus-visible:outline-2"
                    >
                        <div class="space-y-3.5">
                            {{-- ป้ายสถานะ และคำเตือน --}}
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span
                                    x-bind:class="
                                        item.is_required
                                            ? 'border-primary/25 bg-secondary text-secondary-foreground'
                                            : 'border-border bg-muted text-muted-foreground'
                                    "
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold"
                                    x-text="item.is_required ? 'ทักษะจำเป็น' : 'ทักษะเสริม'"
                                ></span>

                                <x-ui.badge
                                    variant="neutral"
                                    x-show="item.is_available && !item.is_mapped"
                                >
                                    รายการใหม่
                                </x-ui.badge>

                                <x-ui.badge variant="danger" x-show="!item.is_available">
                                    ปิดใช้งานแล้ว
                                </x-ui.badge>
                            </div>

                            {{-- ชื่อทักษะ และหมวดหมู่ --}}
                            <div class="min-w-0 space-y-1">
                                <h3
                                    class="text-foreground text-base leading-snug font-semibold break-words"
                                    x-text="item.name"
                                ></h3>
                                <p
                                    class="text-muted-foreground text-xs"
                                    x-show="
                                        item.canonical_name && item.canonical_name !== item.name
                                    "
                                    x-text="'จัดอยู่ในกลุ่ม ' + item.canonical_name"
                                ></p>
                                <p
                                    class="text-muted-foreground text-xs"
                                    x-text="item.category_name || 'ทักษะเพิ่มเติม (รอจัดหมวดหมู่)'"
                                ></p>
                            </div>

                            {{-- แถบระดับความเชี่ยวชาญ 5 ระดับ (Read-Only) --}}
                            <div
                                class="border-border/80 bg-muted/45 pointer-events-none rounded-lg border px-3 py-2.5 select-none"
                                x-bind:aria-label="
                                    'ระดับความเชี่ยวชาญ ' + skillCardLevelLabel(item.required_level)
                                "
                            >
                                <div class="flex items-center justify-between gap-2 text-xs">
                                    <span class="text-muted-foreground font-medium"
                                        >ระดับความเชี่ยวชาญ</span
                                    >
                                    <span
                                        class="text-primary font-semibold tabular-nums"
                                        x-text="skillCardLevelLabel(item.required_level)"
                                    ></span>
                                </div>
                                <div class="mt-2 grid grid-cols-5 gap-1.5" aria-hidden="true">
                                    <template
                                        x-for="lvl in skillCardLevels"
                                        :key="'bar-' + item.uid + '-' + lvl.value"
                                    >
                                        <span
                                            x-bind:class="
                                                lvl.value <= item.required_level
                                                    ? 'bg-primary'
                                                    : 'bg-border'
                                            "
                                            class="block h-2 rounded-full transition-colors"
                                        ></span>
                                    </template>
                                </div>
                            </div>

                            {{-- ข้อความ Error รายใบ (กรณี 422) --}}
                            <template x-for="message in skillRowErrors(index)" :key="message">
                                <p
                                    role="alert"
                                    class="text-danger text-xs font-medium"
                                    x-text="message"
                                ></p>
                            </template>
                        </div>

                        {{-- ปุ่มแก้ไข และ ลบ --}}
                        <div
                            class="border-border mt-4 flex items-center justify-end gap-2 border-t pt-3"
                        >
                            <button
                                type="button"
                                x-on:click="openEditSkillModal(index)"
                                x-bind:aria-label="'แก้ไขรายละเอียดทักษะ ' + item.name"
                                class="border-border bg-surface text-foreground hover:border-primary/50 hover:bg-secondary/50 hover:text-secondary-foreground focus-visible:outline-ring inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                <x-ui.icon name="edit" class="size-3.5" />
                                แก้ไข
                            </button>
                            <button
                                type="button"
                                x-on:click="removeSkill(index)"
                                x-bind:aria-label="'ลบทักษะ ' + item.name"
                                class="border-border bg-surface text-muted-foreground hover:border-danger/40 hover:bg-danger-soft hover:text-danger focus-visible:outline-ring inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md border px-3 py-1.5 text-xs font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                <x-ui.icon name="trash" class="size-3.5" />
                                ลบ
                            </button>
                        </div>
                    </article>
                </template>

                {{-- การ์ดเส้นประ "+ เพิ่มทักษะใหม่" ในช่องถัดไป --}}
                <button
                    type="button"
                    x-on:click="openSkillWizardModal()"
                    x-bind:disabled="isSkillLimitReached"
                    aria-haspopup="dialog"
                    aria-controls="skill-wizard-modal"
                    class="border-border bg-surface/60 hover:border-primary hover:bg-secondary/35 focus-visible:outline-ring disabled:hover:border-border disabled:hover:bg-surface/60 flex min-h-48 w-full cursor-pointer flex-col items-center justify-center gap-2.5 rounded-xl border-2 border-dashed p-5 text-center transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span
                        class="bg-secondary text-primary inline-flex size-10 items-center justify-center rounded-full"
                    >
                        <x-ui.icon name="plus" class="size-5" />
                    </span>
                    <span class="text-primary text-sm font-semibold">+ เพิ่มทักษะใหม่</span>
                    <span
                        class="text-muted-foreground text-xs"
                        x-text="
                            isSkillLimitReached
                                ? 'เลือกครบ ' + maxSkills + ' ทักษะสูงสุดแล้ว'
                                : 'เลือกจากหมวดหมู่ หรือพิมพ์เพิ่มทักษะที่ต้องการ'
                        "
                    ></span>
                </button>
            </div>
        </section>

        {{-- ===== ปุ่มบันทึก ===== --}}
        <div
            class="border-border flex flex-col-reverse gap-4 border-t pt-6 sm:flex-row sm:items-center sm:justify-between"
        >
            <x-ui.button variant="ghost" href="#" x-bind:href="listUrl">ยกเลิก</x-ui.button>

            <div class="flex flex-col gap-3 sm:flex-row">
                <button
                    type="submit"
                    x-bind:disabled="saving !== null"
                    x-bind:aria-busy="saving === 'save_draft' ? 'true' : null"
                    class="border-border bg-surface text-foreground hover:bg-muted focus-visible:outline-ring inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-md border px-4 py-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50"
                >
                    <span
                        x-show="saving === 'save_draft'"
                        x-cloak
                        aria-hidden="true"
                        class="size-4 shrink-0 animate-spin rounded-full border-2 border-current border-r-transparent"
                    ></span>
                    บันทึกฉบับร่าง
                </button>
                <button
                    type="button"
                    x-on:click="requestSave('submit')"
                    x-bind:disabled="!canSubmit || saving !== null"
                    x-bind:aria-busy="saving === 'submit' ? 'true' : null"
                    class="bg-primary text-primary-foreground hover:bg-primary-hover focus-visible:outline-ring inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-md px-4 py-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50"
                >
                    <span
                        x-show="saving === 'submit'"
                        x-cloak
                        aria-hidden="true"
                        class="size-4 shrink-0 animate-spin rounded-full border-2 border-current border-r-transparent"
                    ></span>
                    เผยแพร่ประกาศงาน
                </button>
            </div>
        </div>
    </form>

    {{-- ===== Modal เลือกทักษะแบบ 3 ขั้นตอน (3-Step Wizard) ===== --}}
    <x-ui.modal
        id="skill-wizard-modal"
        title="เลือกทักษะที่ต้องการและระดับความเชี่ยวชาญ"
        max-width="max-w-3xl"
        x-ref="skillWizardDialog"
        x-on:close="onSkillWizardClosed()"
    >
        <div class="space-y-5">
            {{-- แถบแสดงขั้นตอน 1–3 --}}
            <nav aria-label="ขั้นตอนการเลือกทักษะ" class="border-border border-b pb-4">
                <ol class="grid grid-cols-3 gap-2">
                    <li>
                        <button
                            type="button"
                            x-on:click="goToWizardStep(1)"
                            x-bind:aria-current="wizardStep === 1 ? 'step' : null"
                            x-bind:class="
                                wizardStep === 1
                                    ? 'border-primary bg-secondary text-secondary-foreground font-semibold'
                                    : 'border-border bg-surface text-foreground hover:bg-muted/60'
                            "
                            class="focus-visible:outline-ring flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-left text-xs transition-colors focus-visible:outline-2 sm:text-sm"
                        >
                            <span
                                x-bind:class="
                                    wizardStep === 1
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted text-muted-foreground'
                                "
                                class="inline-flex size-5 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums"
                            >
                                1
                            </span>
                            <span class="truncate">เลือกหมวดหมู่</span>
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            x-on:click="goToWizardStep(2)"
                            x-bind:disabled="!wizardCategorySlug"
                            x-bind:aria-current="wizardStep === 2 ? 'step' : null"
                            x-bind:class="
                                wizardStep === 2
                                    ? 'border-primary bg-secondary text-secondary-foreground font-semibold'
                                    : 'border-border bg-surface text-foreground hover:bg-muted/60'
                            "
                            class="focus-visible:outline-ring flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-left text-xs transition-colors focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm"
                        >
                            <span
                                x-bind:class="
                                    wizardStep === 2
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted text-muted-foreground'
                                "
                                class="inline-flex size-5 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums"
                            >
                                2
                            </span>
                            <span class="truncate">เลือกทักษะ</span>
                        </button>
                    </li>
                    <li>
                        <button
                            type="button"
                            x-on:click="goToWizardStep(3)"
                            x-bind:disabled="wizardDraftSkills.length === 0"
                            x-bind:aria-current="wizardStep === 3 ? 'step' : null"
                            x-bind:class="
                                wizardStep === 3
                                    ? 'border-primary bg-secondary text-secondary-foreground font-semibold'
                                    : 'border-border bg-surface text-foreground hover:bg-muted/60'
                            "
                            class="focus-visible:outline-ring flex min-h-10 w-full cursor-pointer items-center gap-2 rounded-lg border px-3 py-2 text-left text-xs transition-colors focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-50 sm:text-sm"
                        >
                            <span
                                x-bind:class="
                                    wizardStep === 3
                                        ? 'bg-primary text-primary-foreground'
                                        : 'bg-muted text-muted-foreground'
                                "
                                class="inline-flex size-5 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums"
                            >
                                3
                            </span>
                            <span class="truncate">กำหนดระดับ</span>
                        </button>
                    </li>
                </ol>
            </nav>

            {{-- แจ้งเตือนเมื่อเลือกครบ 15 ทักษะ --}}
            <p
                x-show="isWizardLimitReached && (wizardStep === 1 || wizardStep === 2)"
                x-cloak
                role="status"
                class="border-warning/35 bg-warning-soft text-foreground rounded-lg border px-3.5 py-2.5 text-xs"
            >เลือกครบ <span class="font-semibold" x-text="maxSkills"></span> ทักษะสูงสุดแล้ว หากต้องการเพิ่มรายการอื่น กรุณานำเครื่องหมายถูกออกจากทักษะที่เลือกไว้ก่อน</p>

            {{-- ===== ขั้นตอนที่ 1: เลือกหมวดหมู่ ===== --}}
            <div x-show="wizardStep === 1" class="space-y-4">
                <div>
                    <label
                        for="wizard-step1-search"
                        class="text-foreground mb-1.5 block text-sm font-medium"
                    >
                        ค้นหาทักษะ หรือพิมพ์เพิ่มทักษะใหม่
                    </label>
                    <div class="relative">
                        <x-ui.icon
                            name="search"
                            class="text-muted-foreground pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2"
                        />
                        <input
                            id="wizard-step1-search"
                            type="text"
                            maxlength="255"
                            autocomplete="off"
                            x-model="wizardSearch"
                            x-on:keydown.enter.prevent="onWizardSearchEnter()"
                            placeholder="พิมพ์ชื่อทักษะเพื่อค้นหาจากทุกหมวดหมู่ หรือพิมพ์ชื่อทักษะใหม่..."
                            class="border-input bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-lg border py-2 pr-9 pl-10 text-sm focus-visible:outline-2 focus-visible:outline-offset-1"
                        />
                        <button
                            type="button"
                            x-show="wizardSearch.length > 0"
                            x-cloak
                            x-on:click="wizardSearch = ''"
                            aria-label="ล้างคำค้นหา"
                            class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring absolute top-1/2 right-2 inline-flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md focus-visible:outline-2"
                        >
                            <x-ui.icon name="close" class="size-4" />
                        </button>
                    </div>
                </div>

                {{-- ปุ่มเพิ่มทักษะใหม่เอง (เมื่อพิมพ์คำที่ไม่มีในระบบ) --}}
                <template x-if="canCreateWizardCustomSkill">
                    <button
                        type="button"
                        x-on:click="addWizardCustomSkill()"
                        x-bind:disabled="
                            isWizardLimitReached || isWizardCustomSkillAdded(trimmedWizardSearch)
                        "
                        class="border-primary/40 bg-secondary/45 text-primary hover:bg-secondary focus-visible:outline-ring flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-lg border px-4 py-2.5 text-left text-sm font-semibold transition-colors focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-55"
                    >
                        <span class="break-words" x-text="wizardCustomSkillButtonLabel"></span>
                        <span class="text-muted-foreground shrink-0 text-xs font-normal"
                            >กดเพื่อเพิ่มในรายการที่เลือก</span
                        >
                    </button>
                </template>

                {{-- กรณีไม่ได้พิมพ์ค้นหา: แสดงการ์ดหมวดหมู่แบบ 2 คอลัมน์ --}}
                <div
                    x-show="trimmedWizardSearch === ''"
                    class="max-h-[52dvh] space-y-4 overflow-y-auto pr-1"
                >
                    <div class="grid gap-3 sm:grid-cols-2">
                        <template
                            x-for="category in skillCategories"
                            :key="'wiz-cat-' + category.slug"
                        >
                            <button
                                type="button"
                                x-on:click="openWizardCategory(category.slug)"
                                x-bind:class="
                                    wizardCategorySelectedCount(category) > 0
                                        ? 'border-primary/50 bg-secondary/25 hover:border-primary hover:bg-secondary/45'
                                        : 'border-border bg-surface hover:border-primary/60 hover:bg-muted/45'
                                "
                                class="focus-visible:outline-ring flex min-h-24 cursor-pointer flex-col justify-between gap-3 rounded-xl border p-4 text-left transition-colors focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                <div class="flex items-start justify-between gap-2">
                                    <span
                                        class="text-foreground text-sm leading-snug font-semibold"
                                        x-text="category.name"
                                    ></span>
                                    <x-ui.icon
                                        name="chevron-right"
                                        class="text-muted-foreground mt-0.5 size-4 shrink-0"
                                    />
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span
                                        class="text-muted-foreground text-xs tabular-nums"
                                        x-text="wizardCategoryTotalCount(category) + ' ทักษะ'"
                                    ></span>
                                    <span
                                        x-bind:class="
                                            wizardCategorySelectedCount(category) > 0
                                                ? 'bg-primary text-primary-foreground border-primary'
                                                : 'bg-muted text-muted-foreground border-border'
                                        "
                                        class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium tabular-nums"
                                        x-text="'เลือกแล้ว ' + wizardCategorySelectedCount(category)"
                                    ></span>
                                </div>
                            </button>
                        </template>
                    </div>

                    {{-- แสดงรายการทักษะที่พิมพ์เพิ่มเอง (ไม่มีหมวดหมู่) หากมี --}}
                    <div
                        x-show="wizardCustomDraftSkills.length > 0"
                        x-cloak
                        class="border-border bg-muted/40 rounded-xl border p-3.5"
                    >
                        <p class="text-foreground text-xs font-semibold">ทักษะที่พิมพ์เพิ่มใหม่ (<span x-text="wizardCustomDraftSkills.length"></span>)</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <template
                                x-for="custom in wizardCustomDraftSkills"
                                :key="'custom-pill-' + custom.uid"
                            >
                                <span
                                    class="border-primary/30 bg-surface text-foreground inline-flex items-center gap-1.5 rounded-full border py-1 pr-2 pl-3 text-xs font-medium"
                                >
                                    <span x-text="custom.name"></span>
                                    <button
                                        type="button"
                                        x-on:click="
                                            removeWizardDraftSkill(
                                                wizardDraftSkills.findIndex(
                                                    (s) => s.uid === custom.uid
                                                )
                                            )
                                        "
                                        x-bind:aria-label="'นำทักษะ ' + custom.name + ' ออก'"
                                        class="text-muted-foreground hover:bg-muted hover:text-danger focus-visible:outline-ring inline-flex size-5 cursor-pointer items-center justify-center rounded-full focus-visible:outline-2"
                                    >
                                        <x-ui.icon name="close" class="size-3" />
                                    </button>
                                </span>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- กรณีกำลังพิมพ์ค้นหาในขั้นตอนที่ 1: แสดงผลลัพธ์ทักษะให้ติ๊กเลือกได้ทันที --}}
                <div
                    x-show="trimmedWizardSearch !== ''"
                    x-cloak
                    class="max-h-[48dvh] space-y-2 overflow-y-auto pr-1"
                >
                    <template x-for="opt in wizardFilteredOptions" :key="'wiz-s1-' + opt.key">
                        <label
                            x-bind:class="
                                isWizardOptionSelected(opt)
                                    ? 'border-primary bg-secondary/35'
                                    : 'border-border bg-surface hover:bg-muted/45'
                            "
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition-colors has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-55"
                        >
                            <input
                                type="checkbox"
                                class="accent-primary focus-visible:outline-ring mt-0.5 size-4 shrink-0 rounded focus-visible:outline-2"
                                x-bind:checked="isWizardOptionSelected(opt)"
                                x-bind:disabled="
                                    !isWizardOptionSelected(opt) && isWizardLimitReached
                                "
                                x-on:change="toggleWizardSkillOption(opt)"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="text-foreground block text-sm font-medium break-words"
                                    x-text="opt.display_label"
                                ></span>
                                <span
                                    class="text-muted-foreground mt-0.5 block text-xs"
                                    x-text="opt.category?.name"
                                ></span>
                            </span>
                        </label>
                    </template>

                    <p
                        x-show="wizardFilteredOptions.length === 0 && !canCreateWizardCustomSkill"
                        class="text-muted-foreground py-8 text-center text-sm"
                    >ไม่พบทักษะที่ตรงกับคำค้นหา</p>
                </div>
            </div>

            {{-- ===== ขั้นตอนที่ 2: เลือกทักษะในหมวดหมู่ (Checkbox Multi-select) ===== --}}
            <div x-show="wizardStep === 2" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <button
                        type="button"
                        x-on:click="backToWizardCategories()"
                        class="text-primary hover:bg-secondary/60 focus-visible:outline-ring inline-flex min-h-9 cursor-pointer items-center gap-1.5 rounded-md px-2.5 py-1 text-sm font-medium transition-colors focus-visible:outline-2"
                    >
                        <x-ui.icon name="chevron-left" class="size-4" />
                        ย้อนกลับไปเลือกหมวดหมู่
                    </button>

                    <div class="flex items-center gap-2" x-show="activeWizardCategory">
                        <span
                            class="text-foreground text-sm font-semibold"
                            x-text="activeWizardCategory?.name"
                        ></span>
                        <span
                            class="border-border bg-secondary text-secondary-foreground inline-flex items-center rounded-full border px-2.5 py-0.5 text-xs font-medium tabular-nums"
                            x-text="
                                activeWizardCategory
                                    ? 'เลือกแล้ว ' + wizardCategorySelectedCount(activeWizardCategory)
                                    : ''
                            "
                        ></span>
                    </div>
                </div>

                <div>
                    <label for="wizard-step2-search" class="sr-only">
                        ค้นหาทักษะในหมวดหมู่ หรือพิมพ์เพิ่มทักษะใหม่
                    </label>
                    <div class="relative">
                        <x-ui.icon
                            name="search"
                            class="text-muted-foreground pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2"
                        />
                        <input
                            id="wizard-step2-search"
                            type="text"
                            maxlength="255"
                            autocomplete="off"
                            x-model="wizardSearch"
                            x-on:keydown.enter.prevent="onWizardSearchEnter()"
                            placeholder="ค้นหาทักษะในหมวดนี้ หรือพิมพ์เพิ่มทักษะใหม่..."
                            class="border-input bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-lg border py-2 pr-9 pl-10 text-sm focus-visible:outline-2 focus-visible:outline-offset-1"
                        />
                        <button
                            type="button"
                            x-show="wizardSearch.length > 0"
                            x-cloak
                            x-on:click="wizardSearch = ''"
                            aria-label="ล้างคำค้นหา"
                            class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring absolute top-1/2 right-2 inline-flex size-7 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md focus-visible:outline-2"
                        >
                            <x-ui.icon name="close" class="size-4" />
                        </button>
                    </div>
                </div>

                <template x-if="canCreateWizardCustomSkill">
                    <button
                        type="button"
                        x-on:click="addWizardCustomSkill()"
                        x-bind:disabled="
                            isWizardLimitReached || isWizardCustomSkillAdded(trimmedWizardSearch)
                        "
                        class="border-primary/40 bg-secondary/45 text-primary hover:bg-secondary focus-visible:outline-ring flex min-h-11 w-full cursor-pointer items-center justify-between gap-3 rounded-lg border px-4 py-2.5 text-left text-sm font-semibold transition-colors focus-visible:outline-2 disabled:cursor-not-allowed disabled:opacity-55"
                    >
                        <span class="break-words" x-text="wizardCustomSkillButtonLabel"></span>
                        <span class="text-muted-foreground shrink-0 text-xs font-normal"
                            >กดเพื่อเพิ่มในรายการที่เลือก</span
                        >
                    </button>
                </template>

                <div class="max-h-[48dvh] space-y-2 overflow-y-auto pr-1">
                    <template x-for="opt in wizardFilteredOptions" :key="'wiz-s2-' + opt.key">
                        <label
                            x-bind:class="
                                isWizardOptionSelected(opt)
                                    ? 'border-primary bg-secondary/35'
                                    : 'border-border bg-surface hover:bg-muted/45'
                            "
                            class="flex cursor-pointer items-start gap-3 rounded-lg border p-3.5 transition-colors has-[:disabled]:cursor-not-allowed has-[:disabled]:opacity-55"
                        >
                            <input
                                type="checkbox"
                                class="accent-primary focus-visible:outline-ring mt-0.5 size-4 shrink-0 rounded focus-visible:outline-2"
                                x-bind:checked="isWizardOptionSelected(opt)"
                                x-bind:disabled="
                                    !isWizardOptionSelected(opt) && isWizardLimitReached
                                "
                                x-on:change="toggleWizardSkillOption(opt)"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    class="text-foreground block text-sm font-medium break-words"
                                    x-text="opt.display_label"
                                ></span>
                                <span
                                    class="text-muted-foreground mt-0.5 block text-xs"
                                    x-show="opt.description && !opt.is_keyword"
                                    x-text="opt.description"
                                ></span>
                            </span>
                        </label>
                    </template>

                    <p
                        x-show="wizardFilteredOptions.length === 0 && !canCreateWizardCustomSkill"
                        class="text-muted-foreground py-8 text-center text-sm"
                    >ไม่พบทักษะในหมวดหมู่นี้ที่ตรงกับคำค้นหา</p>
                </div>
            </div>

            {{-- ===== ขั้นตอนที่ 3: กำหนดระดับความเชี่ยวชาญและประเภททักษะ ===== --}}
            <div x-show="wizardStep === 3" x-cloak class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <p class="text-foreground text-sm font-semibold">กำหนดระดับความเชี่ยวชาญของทักษะที่เลือก (<span class="tabular-nums" x-text="wizardDraftSkills.length"></span> รายการ)</p>
                        <p class="text-muted-foreground text-xs">ทักษะจำเป็น
                        <span class="text-foreground font-semibold tabular-nums" x-text="wizardRequiredCount"></span>
                        รายการ · ทักษะเสริม
                        <span class="text-foreground font-semibold tabular-nums" x-text="wizardDraftSkills.length -
                                wizardRequiredCount"></span>
                        รายการ</p>
                    </div>
                    <button
                        type="button"
                        x-on:click="goToWizardStep(1)"
                        class="text-primary hover:bg-secondary/60 focus-visible:outline-ring inline-flex min-h-8 cursor-pointer items-center gap-1 rounded-md px-2.5 py-1 text-xs font-semibold transition-colors focus-visible:outline-2"
                    >
                        + เลือกทักษะเพิ่มจากหมวดหมู่
                    </button>
                </div>

                <p
                    x-show="wizardDraftSkills.length > 0 && wizardRequiredCount === 0"
                    x-cloak
                    role="status"
                    class="border-warning/35 bg-warning-soft text-foreground rounded-lg border px-3.5 py-2.5 text-xs"
                >คำแนะนำ: ก่อนเผยแพร่ประกาศงานต้องมี “ทักษะจำเป็น” อย่างน้อย 1 รายการ</p>

                <p
                    x-show="wizardDraftSkills.length === 0"
                    class="border-border text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm"
                >ยังไม่มีทักษะที่เลือก กรุณาย้อนกลับไปเลือกทักษะอย่างน้อย 1 รายการ</p>

                <div
                    x-show="wizardDraftSkills.length > 0"
                    class="max-h-[50dvh] space-y-3.5 overflow-y-auto pr-1"
                >
                    <template
                        x-for="(draft, draftIndex) in wizardDraftSkills"
                        :key="'wiz-s3-' + draft.uid"
                    >
                        <div class="border-border bg-surface space-y-3 rounded-xl border p-4">
                            <div
                                class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
                            >
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span
                                            class="text-foreground text-sm font-semibold break-words"
                                            x-text="draft.name"
                                        ></span>
                                        <x-ui.badge
                                            variant="neutral"
                                            x-show="draft.is_available && !draft.is_mapped"
                                        >
                                            รายการใหม่
                                        </x-ui.badge>
                                        <x-ui.badge variant="danger" x-show="!draft.is_available">
                                            ปิดใช้งานแล้ว
                                        </x-ui.badge>
                                    </div>
                                    <p
                                        class="text-muted-foreground mt-0.5 text-xs"
                                        x-text="draft.category_name || 'ทักษะเพิ่มเติม (รอจัดหมวดหมู่)'"
                                    ></p>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    {{-- สลับ ทักษะจำเป็น / ทักษะเสริม --}}
                                    <div
                                        role="group"
                                        x-bind:aria-label="'ประเภทความสำคัญของ ' + draft.name"
                                        class="border-border bg-muted inline-flex rounded-lg border p-0.5"
                                    >
                                        <button
                                            type="button"
                                            x-on:click="setWizardSkillRequired(draftIndex, true)"
                                            x-bind:aria-pressed="
                                                draft.is_required ? 'true' : 'false'
                                            "
                                            x-bind:class="
                                                draft.is_required
                                                    ? 'bg-primary text-primary-foreground shadow-xs'
                                                    : 'text-muted-foreground hover:text-foreground'
                                            "
                                            class="focus-visible:outline-ring min-h-8 cursor-pointer rounded-md px-2.5 py-1 text-xs font-medium transition-colors focus-visible:outline-2"
                                        >
                                            ทักษะจำเป็น
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="setWizardSkillRequired(draftIndex, false)"
                                            x-bind:aria-pressed="
                                                !draft.is_required ? 'true' : 'false'
                                            "
                                            x-bind:class="
                                                !draft.is_required
                                                    ? 'bg-surface text-foreground shadow-xs'
                                                    : 'text-muted-foreground hover:text-foreground'
                                            "
                                            class="focus-visible:outline-ring min-h-8 cursor-pointer rounded-md px-2.5 py-1 text-xs font-medium transition-colors focus-visible:outline-2"
                                        >
                                            ทักษะเสริม
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        x-on:click="removeWizardDraftSkill(draftIndex)"
                                        x-bind:aria-label="'นำทักษะ ' + draft.name + ' ออก'"
                                        class="text-muted-foreground hover:bg-danger-soft hover:text-danger focus-visible:outline-ring inline-flex size-8 cursor-pointer items-center justify-center rounded-md transition-colors focus-visible:outline-2"
                                    >
                                        <x-ui.icon name="trash" class="size-4" />
                                    </button>
                                </div>
                            </div>

                            {{-- เลือกระดับ 1–5 --}}
                            <div>
                                <div
                                    role="group"
                                    x-bind:aria-label="'ระดับความเชี่ยวชาญของ ' + draft.name"
                                    class="grid grid-cols-5 gap-1.5"
                                >
                                    <template
                                        x-for="lvl in skillCardLevels"
                                        :key="'wiz-lvl-' + draft.uid + '-' + lvl.value"
                                    >
                                        <button
                                            type="button"
                                            x-on:click="setWizardSkillLevel(draftIndex, lvl.value)"
                                            x-bind:aria-pressed="
                                                draft.required_level === lvl.value
                                                    ? 'true'
                                                    : 'false'
                                            "
                                            x-bind:class="
                                                draft.required_level === lvl.value
                                                    ? 'border-primary bg-primary text-primary-foreground'
                                                    : 'border-border bg-surface text-foreground hover:border-primary/50 hover:bg-muted/60'
                                            "
                                            class="focus-visible:outline-ring flex min-h-12 cursor-pointer flex-col items-center justify-center rounded-lg border px-1 py-1.5 text-center transition-colors focus-visible:outline-2"
                                        >
                                            <span
                                                class="text-sm leading-tight font-semibold tabular-nums"
                                                x-text="lvl.value"
                                            ></span>
                                            <span
                                                class="mt-0.5 line-clamp-1 text-[11px] leading-tight"
                                                x-text="lvl.shortName"
                                            ></span>
                                        </button>
                                    </template>
                                </div>

                                <p
                                    class="bg-muted/65 text-muted-foreground mt-2 rounded-md px-3 py-2 text-xs"
                                    x-text="
                                        'ระดับ ' +
                                        skillCardLevelLabel(draft.required_level) +
                                        ' — ' +
                                        levelDescription(draft)
                                    "
                                ></p>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex w-full flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-muted-foreground text-xs sm:text-sm" aria-live="polite">เลือกไว้
                <span class="text-foreground font-semibold tabular-nums" x-text="wizardDraftSkills.length +
                        ' / ' +
                        maxSkills"></span>
                ทักษะ</p>

                <div class="flex flex-wrap items-center justify-end gap-2.5">
                    {{-- ปุ่มย้อนกลับ (Step 2 และ Step 3) --}}
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        x-show="wizardStep === 2"
                        x-cloak
                        x-on:click="backToWizardCategories()"
                    >
                        ย้อนกลับ
                    </x-ui.button>
                    <x-ui.button
                        variant="outline"
                        size="sm"
                        x-show="wizardStep === 3"
                        x-cloak
                        x-on:click="backFromWizardStep3()"
                    >
                        ย้อนกลับ
                    </x-ui.button>

                    {{-- ปุ่มยกเลิก --}}
                    <x-ui.button variant="ghost" size="sm" x-on:click="closeSkillWizardModal()">
                        ยกเลิก
                    </x-ui.button>

                    {{-- ปุ่มถัดไป (Step 1 และ Step 2) --}}
                    <x-ui.button
                        size="sm"
                        x-show="wizardStep === 1 || wizardStep === 2"
                        x-bind:disabled="wizardDraftSkills.length === 0"
                        x-on:click="goToWizardStep(3)"
                    >
                        <span>ถัดไป: กำหนดระดับ</span>
                        <span
                            class="tabular-nums"
                            x-show="wizardDraftSkills.length > 0"
                            x-text="'(' + wizardDraftSkills.length + ')'"
                        ></span>
                    </x-ui.button>

                    {{-- ปุ่มยืนยันการเลือก (Step 3) --}}
                    <x-ui.button
                        size="sm"
                        x-show="wizardStep === 3"
                        x-cloak
                        x-on:click="confirmWizardSelection()"
                    >
                        ยืนยันการเลือก
                    </x-ui.button>
                </div>
            </div>
        </x-slot:footer>
    </x-ui.modal>

    {{-- ===== Modal แก้ไขรายละเอียดทักษะรายใบ ===== --}}
    <x-ui.modal
        id="skill-edit-modal"
        title="แก้ไขรายละเอียดทักษะ"
        max-width="max-w-xl"
        x-ref="skillEditDialog"
        x-on:close="onEditSkillModalClosed()"
    >
        <div x-show="editingSkillDraft !== null" class="space-y-5">
            {{-- ข้อมูลทักษะที่กำลังแก้ไข --}}
            <div class="border-border bg-muted/50 rounded-lg border px-4 py-3">
                <p
                    class="text-foreground text-base font-semibold break-words"
                    x-text="editingSkillDraft?.name"
                ></p>
                <p
                    class="text-muted-foreground mt-0.5 text-xs"
                    x-text="editingSkillDraft?.category_name || 'ทักษะเพิ่มเติม (รอจัดหมวดหมู่)'"
                ></p>
            </div>

            {{-- 1. สลับ ทักษะจำเป็น / ทักษะเสริม --}}
            <fieldset class="space-y-2">
                <legend class="text-foreground text-sm font-semibold">ประเภทความสำคัญของทักษะ</legend>
                <div class="grid grid-cols-2 gap-2.5">
                    <label
                        x-bind:class="
                            editingSkillDraft?.is_required
                                ? 'border-primary bg-secondary/55 text-secondary-foreground font-semibold'
                                : 'border-border bg-surface text-foreground hover:bg-muted/50'
                        "
                        class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2 text-center text-sm transition-colors"
                    >
                        <input
                            type="radio"
                            name="edit-skill-required"
                            class="accent-primary size-4"
                            x-bind:checked="Boolean(editingSkillDraft?.is_required)"
                            x-on:change="setEditingSkillRequired(true)"
                        />
                        <span>ทักษะจำเป็น</span>
                    </label>
                    <label
                        x-bind:class="
                            editingSkillDraft && !editingSkillDraft.is_required
                                ? 'border-primary bg-secondary/55 text-secondary-foreground font-semibold'
                                : 'border-border bg-surface text-foreground hover:bg-muted/50'
                        "
                        class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border px-3 py-2 text-center text-sm transition-colors"
                    >
                        <input
                            type="radio"
                            name="edit-skill-required"
                            class="accent-primary size-4"
                            x-bind:checked="
                                Boolean(editingSkillDraft && !editingSkillDraft.is_required)
                            "
                            x-on:change="setEditingSkillRequired(false)"
                        />
                        <span>ทักษะเสริม</span>
                    </label>
                </div>
            </fieldset>

            {{-- 2. เลือกระดับความเชี่ยวชาญ 1–5 (การ์ดแนวตั้งพร้อมคำอธิบาย) --}}
            <fieldset class="space-y-2">
                <legend class="text-foreground text-sm font-semibold">
                    ระดับความเชี่ยวชาญที่ต้องการ (1–5)
                </legend>
                <div class="max-h-[46dvh] space-y-2 overflow-y-auto pr-1">
                    <template x-for="lvl in skillCardLevels" :key="'edit-lvl-' + lvl.value">
                        <label
                            x-bind:class="
                                editingSkillDraft?.required_level === lvl.value
                                    ? 'border-primary bg-secondary/45'
                                    : 'border-border bg-surface hover:border-primary/40 hover:bg-muted/40'
                            "
                            class="flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition-colors"
                        >
                            <input
                                type="radio"
                                name="edit-skill-level"
                                class="accent-primary mt-1 size-4 shrink-0"
                                x-bind:value="lvl.value"
                                x-bind:checked="editingSkillDraft?.required_level === lvl.value"
                                x-on:change="setEditingSkillLevel(lvl.value)"
                            />
                            <span class="min-w-0 flex-1">
                                <span
                                    x-bind:class="
                                        editingSkillDraft?.required_level === lvl.value
                                            ? 'text-primary'
                                            : 'text-foreground'
                                    "
                                    class="block text-sm font-semibold"
                                    x-text="'ระดับ ' + lvl.label"
                                ></span>
                                <span
                                    class="text-muted-foreground mt-0.5 block text-xs leading-relaxed"
                                    x-text="levelDescriptionFor(editingSkillDraft, lvl.value)"
                                ></span>
                            </span>
                        </label>
                    </template>
                </div>
            </fieldset>
        </div>

        <x-slot:footer>
            <x-ui.button variant="outline" x-on:click="closeEditSkillModal()"> ยกเลิก </x-ui.button>
            <x-ui.button x-on:click="saveEditedSkill()"> บันทึกการเปลี่ยนแปลง </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>

    {{-- Modal ยืนยันเมื่อเปลี่ยนประกาศที่กำลังเผยแพร่กลับเป็นฉบับร่าง (อยู่นอก <form>) --}}
    <x-ui.modal
        id="confirm-approved-draft"
        title="เปลี่ยนประกาศที่เผยแพร่อยู่เป็นฉบับร่าง?"
        x-ref="approvedDraftConfirmDialog"
    >
        <p class="text-foreground">ประกาศจะถูกซ่อนจากหน้าเว็บไซต์ชั่วคราว และจะไม่แสดงต่อผู้หางานจนกว่าคุณจะกดเผยแพร่ประกาศงานอีกครั้ง</p>

        <x-slot:footer>
            <x-ui.button variant="outline" x-on:click="$refs.approvedDraftConfirmDialog.close()">
                ยกเลิก
            </x-ui.button>
            <x-ui.button x-on:click="confirmApprovedDraftSave()"> ยืนยันบันทึกเป็นฉบับร่าง </x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
