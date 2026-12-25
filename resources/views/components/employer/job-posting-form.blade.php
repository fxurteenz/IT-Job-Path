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
                <p class="text-foreground">ข้อมูลบางรายการถูกผู้ดูแลระบบปิดใช้งานแล้ว กรุณาเปลี่ยนกลุ่มตำแหน่งงานหรือนำทักษะที่มีป้าย “ปิดใช้งานแล้ว” ออกก่อนบันทึก</p>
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
                        label="ชื่อตำแหน่งงาน"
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
                        กลุ่มตำแหน่งงาน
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
                            aria-label="ล้างกลุ่มตำแหน่งงานที่เลือก"
                            class="text-muted-foreground hover:bg-muted hover:text-foreground focus-visible:outline-ring absolute top-1/2 right-2 inline-flex size-8 -translate-y-1/2 cursor-pointer items-center justify-center rounded-md focus-visible:outline-2"
                        >
                            <x-ui.icon name="close" class="size-4" />
                        </button>

                        {{-- รายการตัวเลือกตำแหน่งงาน (Listbox) --}}
                        <ul
                            id="job-role-listbox"
                            role="listbox"
                            aria-label="ตัวเลือกกลุ่มตำแหน่งงาน"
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
                            <p class="text-danger font-medium">กลุ่มตำแหน่งงานนี้ถูกปิดใช้งานแล้ว กรุณาเลือกหรือพิมพ์กลุ่มตำแหน่งงานใหม่</p>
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

        {{-- ===== Section 3: ทักษะที่ต้องการ (Skill Combobox) ===== --}}
        <section
            id="skills"
            tabindex="-1"
            aria-labelledby="section-skills-heading"
            aria-describedby="skills-error"
            class="{{ $cardClasses }} focus-visible:outline-ring focus-visible:outline-2"
        >
            <header class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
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
                class="border-danger/25 bg-danger-soft text-danger mb-5 rounded-md border px-3.5 py-2.5 text-sm font-medium"
            ></p>

            <div class="grid gap-6 lg:grid-cols-5">
                {{-- Combobox ค้นหาและพิมพ์เพิ่มทักษะ --}}
                <div
                    class="space-y-3 lg:col-span-2"
                    data-dirty-ignore
                    x-on:click.outside="skillListboxOpen = false"
                >
                    <label for="skill_combobox" class="text-foreground text-sm font-medium">
                        ค้นหาหรือพิมพ์เพิ่มทักษะ
                    </label>
                    <div class="relative">
                        <x-ui.icon
                            name="search"
                            class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                        />
                        <input
                            id="skill_combobox"
                            type="text"
                            role="combobox"
                            aria-autocomplete="list"
                            aria-haspopup="listbox"
                            aria-controls="skill-listbox"
                            x-bind:aria-expanded="skillListboxOpen ? 'true' : 'false'"
                            x-bind:aria-activedescendant="skillActiveDescendant"
                            x-model="skillSearch"
                            x-on:focus="skillListboxOpen = true"
                            x-on:input="onSkillSearchInput()"
                            x-on:keydown="onSkillKeydown($event)"
                            maxlength="255"
                            placeholder="พิมพ์ค้นหาทักษะ หรือพิมพ์ทักษะใหม่…"
                            autocomplete="off"
                            class="border-input bg-surface text-foreground placeholder:text-muted-foreground focus-visible:outline-ring min-h-11 w-full rounded-md border py-2 pr-3 pl-9 text-sm focus-visible:outline-2 focus-visible:outline-offset-1"
                        />
                    </div>

                    <div role="group" aria-label="กรองตามหมวดหมู่ทักษะ" class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            x-on:click="skillCategory = ''"
                            x-bind:aria-pressed="skillCategory === '' ? 'true' : 'false'"
                            x-bind:class="
                                skillCategory === ''
                                    ? 'bg-primary text-primary-foreground border-primary'
                                    : 'bg-surface text-foreground border-border hover:bg-muted'
                            "
                            class="focus-visible:outline-ring min-h-8 cursor-pointer rounded-full border px-3 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-2"
                        >
                            ทั้งหมด
                        </button>
                        <template x-for="category in skillCategories" :key="category.slug">
                            <button
                                type="button"
                                x-on:click="skillCategory = category.slug"
                                x-bind:aria-pressed="
                                    skillCategory === category.slug ? 'true' : 'false'
                                "
                                x-bind:class="
                                    skillCategory === category.slug
                                        ? 'bg-primary text-primary-foreground border-primary'
                                        : 'bg-surface text-foreground border-border hover:bg-muted'
                                "
                                x-text="category.name"
                                class="focus-visible:outline-ring min-h-8 cursor-pointer rounded-full border px-3 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-2"
                            ></button>
                        </template>
                    </div>

                    <p
                        x-show="isSkillLimitReached"
                        role="status"
                        class="border-warning/35 bg-warning-soft text-foreground rounded-md border px-3 py-2 text-xs"
                    >เลือกครบ <span x-text="maxSkills"></span> ทักษะแล้ว ลบรายการเดิมก่อนเพิ่มทักษะใหม่</p>

                    <ul
                        id="skill-listbox"
                        role="listbox"
                        aria-label="ตัวเลือกทักษะ"
                        class="border-border divide-border max-h-96 divide-y overflow-y-auto rounded-lg border"
                    >
                        <template x-for="(opt, optIndex) in filteredSkillOptions" :key="opt.key">
                            <li
                                role="option"
                                x-bind:id="'skill-opt-' + optIndex"
                                x-bind:aria-selected="isSkillOptionSelected(opt) ? 'true' : 'false'"
                                x-on:mouseenter="skillActiveIndex = optIndex"
                                x-bind:class="
                                    skillActiveIndex === optIndex && skillListboxOpen
                                        ? 'bg-secondary/50'
                                        : ''
                                "
                                class="flex items-start justify-between gap-3 p-3"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="text-foreground text-sm font-medium break-words"
                                        x-text="opt.display_label"
                                    ></p>
                                    <p
                                        class="text-muted-foreground text-xs"
                                        x-text="opt.category?.name"
                                    ></p>
                                </div>
                                <button
                                    type="button"
                                    x-on:click="addSkillOption(opt)"
                                    x-bind:disabled="
                                        isSkillOptionSelected(opt) || isSkillLimitReached
                                    "
                                    x-bind:aria-label="skillOptionAriaLabel(opt)"
                                    x-text="isSkillOptionSelected(opt) ? 'เลือกแล้ว' : '+ เพิ่ม'"
                                    class="border-border text-primary hover:bg-muted focus-visible:outline-ring min-h-8 shrink-0 cursor-pointer rounded-md border px-3 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                ></button>
                            </li>
                        </template>

                        <template x-if="canCreateCustomSkill">
                            <li
                                id="skill-opt-custom"
                                role="option"
                                aria-selected="false"
                                x-on:mouseenter="skillActiveIndex = filteredSkillOptions.length"
                                class="p-3"
                            >
                                <button
                                    type="button"
                                    x-on:click="addCustomSkill()"
                                    x-bind:disabled="
                                        isSkillLimitReached ||
                                        isCustomSkillAlreadyAdded(trimmedSkillSearch)
                                    "
                                    class="border-primary/40 bg-secondary/40 text-primary hover:bg-secondary focus-visible:outline-ring flex min-h-10 w-full cursor-pointer items-center justify-between gap-2 rounded-md border px-3 py-2 text-left text-sm font-medium focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <span
                                        class="break-words"
                                        x-text="customSkillOptionLabel"
                                    ></span>
                                </button>
                            </li>
                        </template>

                        <li
                            x-show="filteredSkillOptions.length === 0 && !canCreateCustomSkill"
                            class="text-muted-foreground p-6 text-center text-sm"
                        >
                            ไม่พบทักษะที่ตรงกับการค้นหา
                        </li>
                    </ul>
                </div>

                {{-- รายการทักษะที่เลือก --}}
                <div class="lg:col-span-3">
                    <p
                        x-show="selectedSkills.length === 0"
                        class="border-border text-muted-foreground rounded-lg border border-dashed p-8 text-center text-sm"
                    >ยังไม่ได้เลือกทักษะ — พิมพ์ค้นหาแล้วกด “+ เพิ่ม” หรือพิมพ์คำใหม่จากด้านซ้าย</p>

                    <ol class="space-y-4">
                        <template x-for="(item, index) in selectedSkills" :key="item.uid">
                            <li
                                x-bind:id="'skill-row-' + index"
                                tabindex="-1"
                                x-bind:class="
                                    skillRowErrors(index).length > 0 || !item.is_available
                                        ? 'border-danger bg-danger-soft/40'
                                        : 'border-border'
                                "
                                class="focus-visible:outline-ring space-y-4 rounded-lg border p-4 focus-visible:outline-2"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span
                                                class="text-foreground font-medium break-words"
                                                x-text="item.name"
                                            ></span>
                                            <x-ui.badge
                                                variant="neutral"
                                                x-show="item.is_available && !item.is_mapped"
                                            >
                                                รายการใหม่ · รอจัดหมวดเข้าสถิติ
                                            </x-ui.badge>
                                            <x-ui.badge
                                                variant="danger"
                                                x-show="!item.is_available"
                                            >
                                                ปิดใช้งานแล้ว
                                            </x-ui.badge>
                                        </div>
                                        <p
                                            class="text-muted-foreground text-xs"
                                            x-show="
                                                item.canonical_name &&
                                                item.canonical_name !== item.name
                                            "
                                            x-text="'จัดอยู่ในกลุ่ม ' + item.canonical_name"
                                        ></p>
                                        <p
                                            class="text-muted-foreground text-xs"
                                            x-show="item.category_name"
                                            x-text="item.category_name"
                                        ></p>
                                    </div>
                                    <button
                                        type="button"
                                        x-on:click="removeSkill(index)"
                                        x-bind:aria-label="'ลบทักษะ ' + item.name"
                                        class="text-muted-foreground hover:bg-muted hover:text-danger focus-visible:outline-ring inline-flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-md focus-visible:outline-2"
                                    >
                                        <x-ui.icon name="close" class="size-4" />
                                    </button>
                                </div>

                                {{-- ระดับ 1–5 --}}
                                <fieldset
                                    x-bind:id="'skills.' + index + '.required_level'"
                                    tabindex="-1"
                                    x-bind:aria-invalid="
                                        errors['skills.' + index + '.required_level']
                                            ? 'true'
                                            : null
                                    "
                                    class="focus-visible:outline-ring rounded-md focus-visible:outline-2"
                                >
                                    <legend class="text-foreground mb-2 text-sm font-medium">
                                        ระดับความเชี่ยวชาญที่ต้องการ
                                    </legend>
                                    <div class="grid grid-cols-5 gap-2">
                                        <template
                                            x-for="level in skillLevelOptions"
                                            :key="level.value"
                                        >
                                            <label class="cursor-pointer">
                                                <input
                                                    type="radio"
                                                    class="peer sr-only"
                                                    x-bind:name="'level-' + item.uid"
                                                    x-bind:value="level.value"
                                                    x-bind:checked="
                                                        item.required_level === level.value
                                                    "
                                                    x-bind:aria-label="level.label"
                                                    x-on:change="setSkillLevel(index, level.value)"
                                                />
                                                <span
                                                    class="border-border bg-surface text-foreground peer-checked:border-primary peer-checked:bg-primary peer-checked:text-primary-foreground peer-focus-visible:outline-ring hover:bg-muted flex min-h-10 flex-col items-center justify-center rounded-md border text-sm font-semibold tabular-nums peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2"
                                                    aria-hidden="true"
                                                    x-text="level.value"
                                                ></span>
                                            </label>
                                        </template>
                                    </div>
                                </fieldset>

                                <div class="bg-muted rounded-md p-3 text-sm" aria-live="polite">
                                    <p
                                        class="text-foreground font-medium"
                                        x-text="levelLabel(item.required_level)"
                                    ></p>
                                    <p
                                        class="text-muted-foreground mt-1"
                                        x-text="levelDescription(item)"
                                    ></p>
                                </div>

                                {{-- ทักษะจำเป็น / พิจารณาเป็นพิเศษ --}}
                                <fieldset
                                    x-bind:id="'skills.' + index + '.is_required'"
                                    tabindex="-1"
                                    class="focus-visible:outline-ring rounded-md focus-visible:outline-2"
                                >
                                    <legend class="sr-only">ประเภทของทักษะ</legend>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                class="peer sr-only"
                                                x-bind:name="'required-' + item.uid"
                                                x-bind:checked="item.is_required"
                                                x-on:change="setSkillRequired(index, true)"
                                            />
                                            <span
                                                class="border-border text-foreground peer-checked:border-primary peer-checked:bg-secondary peer-checked:text-secondary-foreground peer-focus-visible:outline-ring hover:bg-muted flex min-h-10 items-center justify-center rounded-md border px-2 text-center text-sm font-medium peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2"
                                            >
                                                ทักษะจำเป็น
                                            </span>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input
                                                type="radio"
                                                class="peer sr-only"
                                                x-bind:name="'required-' + item.uid"
                                                x-bind:checked="!item.is_required"
                                                x-on:change="setSkillRequired(index, false)"
                                            />
                                            <span
                                                class="border-border text-foreground peer-checked:border-primary peer-checked:bg-secondary peer-checked:text-secondary-foreground peer-focus-visible:outline-ring hover:bg-muted flex min-h-10 items-center justify-center rounded-md border px-2 text-center text-sm font-medium peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2"
                                            >
                                                พิจารณาเป็นพิเศษ
                                            </span>
                                        </label>
                                    </div>
                                </fieldset>

                                <template x-for="message in skillRowErrors(index)" :key="message">
                                    <p
                                        role="alert"
                                        class="text-danger text-xs font-medium"
                                        x-text="message"
                                    ></p>
                                </template>
                            </li>
                        </template>
                    </ol>
                </div>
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
