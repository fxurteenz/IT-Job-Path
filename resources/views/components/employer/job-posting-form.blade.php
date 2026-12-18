{{--
    ฟอร์มกลางสร้าง / แก้ไข / คัดลอกประกาศงาน (docs/fe/employer-job-postings.md ข้อ 5.3)
    ต้องอยู่ภายใน x-data="employerJobPostingForm(...)" ของหน้า create / edit
    ครอบคลุม: loading, error, หน้าบล็อก (บริษัท rejected / ประกาศ closed), แถบแจ้งเตือน, ฟอร์ม 3 Section และ Modal ยืนยัน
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
                ลองใหม่</x-ui.button
            >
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

    {{-- บล็อก: บริษัทไม่ผ่านการอนุมัติ --}}
    <div
        x-show="pageState === 'ready' && blockedReason === 'company_rejected'"
        x-cloak
        role="alert"
        class="border-danger/25 bg-danger-soft flex flex-col items-center gap-3 rounded-xl border px-6 py-12 text-center"
    >
        <x-ui.icon name="alert" class="text-danger size-8" />
        <p class="text-foreground font-semibold">ไม่สามารถสร้างหรือแก้ไขประกาศงานได้</p>
        <p class="text-muted-foreground max-w-md text-sm">ข้อมูลบริษัทของคุณไม่ผ่านการอนุมัติ จึงดูและลบประกาศเดิมได้เท่านั้น</p>
        <x-ui.button variant="outline" href="#" x-bind:href="listUrl">
            กลับหน้ารายการประกาศ</x-ui.button
        >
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
                    <p class="text-danger font-semibold">เหตุผลที่ผู้ดูแลระบบไม่อนุมัติ</p>
                    <p
                        class="text-foreground mt-1 break-words whitespace-pre-line"
                        x-text="original?.rejection_reason"
                    ></p>
                </div>
            </div>

            <div
                x-show="isEditingApproved"
                role="status"
                class="border-warning/35 bg-warning-soft flex items-start gap-3 rounded-lg border p-4 text-sm"
            >
                <x-ui.icon name="alert" class="text-warning mt-0.5 size-4" />
                <div>
                    <p class="text-foreground font-semibold">ประกาศนี้กำลังเผยแพร่อยู่</p>
                    <p class="text-muted-foreground mt-1">เมื่อบันทึกการแก้ไข ประกาศจะถูกซ่อนจากหน้าเว็บไซต์ชั่วคราวเพื่อรอผู้ดูแลระบบตรวจสอบใหม่</p>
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

                <div class="sm:col-span-2">
                    <x-ui.select
                        id="job_role_id"
                        label="กลุ่มตำแหน่งงาน"
                        required
                        hint="ใช้จัดกลุ่มสถิติความต้องการทักษะของตลาดแรงงาน"
                        x-model="form.job_role_id"
                        error-bind="errors.job_role_id"
                    >
                        <option value="">เลือกกลุ่มตำแหน่งงาน</option>
                        <template x-if="unavailableJobRole">
                            <option
                                x-bind:value="String(unavailableJobRole.id)"
                                x-bind:selected="isUnavailableJobRoleSelected"
                                x-text="unavailableJobRole.name + ' (ปิดใช้งานแล้ว)'"
                            ></option>
                        </template>
                        <template x-for="group in jobRoleGroups" :key="group.label">
                            <optgroup x-bind:label="group.label">
                                <template x-for="role in group.roles" :key="role.id">
                                    <option
                                        x-bind:value="String(role.id)"
                                        x-bind:selected="form.job_role_id === String(role.id)"
                                        x-text="role.name"
                                    ></option>
                                </template>
                            </optgroup>
                        </template>
                    </x-ui.select>
                    <p
                        x-show="isUnavailableJobRoleSelected"
                        class="text-danger mt-1.5 text-xs font-medium"
                    >กลุ่มตำแหน่งงานนี้ถูกปิดใช้งานแล้ว กรุณาเลือกกลุ่มใหม่</p>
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

                <p class="bg-muted text-foreground rounded-md px-3.5 py-2.5 text-sm sm:col-span-2" aria-live="polite">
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

        {{-- ===== Section 3: ทักษะที่ต้องการ (Skill Picker) ===== --}}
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
                    <p class="text-muted-foreground mt-1 text-sm">ก่อนส่งขออนุมัติต้องมีอย่างน้อย 1 ทักษะ และเป็น “ทักษะจำเป็น” อย่างน้อย 1 รายการ</p>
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
                {{-- ค้นหาและเพิ่มทักษะ --}}
                <div class="space-y-3 lg:col-span-2" data-dirty-ignore>
                    <label for="skill-search" class="text-foreground text-sm font-medium"
                        >ค้นหาทักษะ</label
                    >
                    <div class="relative">
                        <x-ui.icon
                            name="search"
                            class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                        />
                        <input
                            id="skill-search"
                            type="search"
                            x-model="skillSearch"
                            x-on:keydown.enter.prevent
                            placeholder="พิมพ์ชื่อทักษะ"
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
                        class="border-border divide-border max-h-96 divide-y overflow-y-auto rounded-lg border"
                    >
                        <template x-for="skill in filteredSkills" :key="skill.id">
                            <li class="flex items-start justify-between gap-3 p-3">
                                <div class="min-w-0">
                                    <p
                                        class="text-foreground text-sm font-medium"
                                        x-text="skill.name"
                                    ></p>
                                    <p
                                        class="text-muted-foreground text-xs"
                                        x-text="skill.category?.name"
                                    ></p>
                                </div>
                                <button
                                    type="button"
                                    x-on:click="addSkill(skill)"
                                    x-bind:disabled="
                                        isSkillSelected(skill.id) || isSkillLimitReached
                                    "
                                    x-bind:aria-label="
                                        isSkillSelected(skill.id)
                                            ? 'เลือกทักษะ ' + skill.name + ' แล้ว'
                                            : 'เพิ่มทักษะ ' + skill.name
                                    "
                                    x-text="isSkillSelected(skill.id) ? 'เลือกแล้ว' : '+ เพิ่ม'"
                                    class="border-border text-primary hover:bg-muted focus-visible:outline-ring min-h-8 shrink-0 cursor-pointer rounded-md border px-3 text-xs font-medium focus-visible:outline-2 focus-visible:outline-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                ></button>
                            </li>
                        </template>
                        <li
                            x-show="filteredSkills.length === 0"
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
                    >ยังไม่ได้เลือกทักษะ — ค้นหาแล้วกด “+ เพิ่ม” จากรายการด้านซ้าย</p>

                    <ol class="space-y-4">
                        <template x-for="(item, index) in selectedSkills" :key="item.skill_id">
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
                                    <div class="min-w-0">
                                        <p class="text-foreground font-medium break-words">
                                            <span x-text="item.name"></span>
                                            <x-ui.badge
                                                variant="danger"
                                                class="ml-1"
                                                x-show="!item.is_available"
                                            >
                                                ปิดใช้งานแล้ว
                                            </x-ui.badge>
                                        </p>
                                        <p
                                            class="text-muted-foreground text-xs"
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
                                                    x-bind:name="'level-' + item.skill_id"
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
                                        x-text="
                                            levelDescription(item) || 'ไม่มีคำอธิบายระดับสำหรับทักษะนี้'
                                        "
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
                                                x-bind:name="'required-' + item.skill_id"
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
                                                x-bind:name="'required-' + item.skill_id"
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
            class="border-border flex flex-col-reverse gap-4 border-t pt-6 sm:flex-row sm:items-start sm:justify-between"
        >
            <x-ui.button variant="ghost" href="#" x-bind:href="listUrl">ยกเลิก</x-ui.button>

            <div class="flex flex-col items-stretch gap-2 sm:items-end">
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
                        x-bind:aria-describedby="!canSubmit ? 'submit-hint' : null"
                        class="bg-primary text-primary-foreground hover:bg-primary-hover focus-visible:outline-ring inline-flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-md px-4 py-2.5 text-sm font-medium transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 disabled:pointer-events-none disabled:opacity-50"
                    >
                        <span
                            x-show="saving === 'submit'"
                            x-cloak
                            aria-hidden="true"
                            class="size-4 shrink-0 animate-spin rounded-full border-2 border-current border-r-transparent"
                        ></span>
                        ส่งขออนุมัติ
                    </button>
                </div>
                <p
                    id="submit-hint"
                    x-show="!canSubmit"
                    class="text-muted-foreground text-xs sm:text-right"
                >ส่งขออนุมัติได้หลังบริษัทได้รับการอนุมัติจากผู้ดูแลระบบ — ระหว่างนี้บันทึกเป็นฉบับร่างไว้ก่อนได้</p>
            </div>
        </div>
    </form>

    {{-- Modal ยืนยันการแก้ไขประกาศที่เผยแพร่อยู่ (อยู่นอก <form> เพราะ Modal มี <form method="dialog"> ของตัวเอง) --}}
    <x-ui.modal
        id="confirm-approved-edit"
        title="ยืนยันการแก้ไขประกาศที่เผยแพร่อยู่"
        x-ref="approvedConfirmDialog"
    >
        <p class="text-foreground">ประกาศจะถูกซ่อนจากหน้าเว็บไซต์ชั่วคราวเพื่อรอผู้ดูแลระบบตรวจสอบใหม่</p>
        <p
            class="text-muted-foreground mt-2 text-sm"
            x-text="
                pendingAction === 'submit'
                    ? 'ประกาศจะถูกส่งเข้าคิวรอตรวจสอบ และกลับมาแสดงเมื่อได้รับการอนุมัติ'
                    : 'ประกาศจะถูกเปลี่ยนเป็นฉบับร่าง และไม่แสดงต่อผู้หางานจนกว่าจะส่งขออนุมัติอีกครั้ง'
            "
        ></p>

        <x-slot:footer>
            <x-ui.button variant="outline" x-on:click="$refs.approvedConfirmDialog.close()">
                ยกเลิก</x-ui.button
            >
            <x-ui.button x-on:click="confirmApprovedSave()">ยืนยันและบันทึก</x-ui.button>
        </x-slot:footer>
    </x-ui.modal>
</div>
