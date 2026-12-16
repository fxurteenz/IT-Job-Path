<x-layouts.auth
    title="ลงทะเบียนผู้ประกอบการ — IT-Job-Path"
    heading="ลงทะเบียนบริษัทผู้ประกอบการ"
    subheading="ข้อมูลบริษัทจะได้รับการตรวจสอบจากผู้ดูแลระบบก่อนเผยแพร่ประกาศงาน"
    width="lg"
>
    <form
        class="space-y-6"
        novalidate
        x-data="registerEmployerForm({ loginUrl: {{ Js::from(route('login')) }} })"
        x-on:submit.prevent="submit"
    >
        <ol aria-label="ขั้นตอนการลงทะเบียน" class="grid grid-cols-2 gap-3">
            <li
                class="flex items-center gap-2.5 text-sm"
                x-bind:aria-current="step === 1 ? 'step' : null"
            >
                <span
                    class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                    x-bind:class="
                        step === 1
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-success-soft text-success'
                    "
                >
                    1
                </span>
                <span
                    x-bind:class="
                        step === 1 ? 'text-foreground font-medium' : 'text-muted-foreground'
                    "
                >
                    ข้อมูลบัญชีและบริษัท
                </span>
            </li>
            <li
                class="flex items-center gap-2.5 text-sm"
                x-bind:aria-current="step === 2 ? 'step' : null"
            >
                <span
                    class="inline-flex size-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                    x-bind:class="
                        step === 2
                            ? 'bg-primary text-primary-foreground'
                            : 'bg-muted text-muted-foreground'
                    "
                >
                    2
                </span>
                <span
                    x-bind:class="
                        step === 2 ? 'text-foreground font-medium' : 'text-muted-foreground'
                    "
                >
                    ข้อมูลติดต่อบริษัท
                </span>
            </li>
        </ol>

        <div
            x-show="formError"
            x-cloak
            role="alert"
            class="border-danger/25 bg-danger-soft text-danger rounded-md border px-4 py-3 text-sm"
            x-text="formError"
        ></div>

        {{-- Step 1: ข้อมูลบัญชีและชื่อบริษัท --}}
        <fieldset class="space-y-5" x-show="step === 1">
            <legend
                x-ref="step1Legend"
                tabindex="-1"
                class="text-foreground mb-5 text-base font-semibold focus:outline-none"
            >
                ขั้นตอนที่ 1 จาก 2: ข้อมูลบัญชีและบริษัท
            </legend>

            <x-ui.input
                id="company_name"
                label="ชื่อบริษัท / องค์กร"
                autocomplete="organization"
                maxlength="255"
                required
                x-model="form.company_name"
                error-bind="errors.company_name"
            />

            <x-ui.input
                id="name"
                label="ชื่อ-นามสกุลผู้ติดต่อ"
                autocomplete="name"
                maxlength="255"
                required
                x-model="form.name"
                error-bind="errors.name"
            />

            <x-ui.input
                id="email"
                type="email"
                label="อีเมลสำหรับเข้าสู่ระบบและติดต่อ"
                autocomplete="email"
                autocorrect="off"
                autocapitalize="none"
                spellcheck="false"
                placeholder="name@company.co.th"
                maxlength="255"
                required
                x-model="form.email"
                error-bind="errors.email"
            />

            <div class="grid gap-5 sm:grid-cols-2">
                <x-ui.input
                    id="password"
                    type="password"
                    label="รหัสผ่าน"
                    hint="ความยาวอย่างน้อย 8 ตัวอักษร"
                    autocomplete="new-password"
                    required
                    x-model="form.password"
                    error-bind="errors.password"
                />

                <x-ui.input
                    id="password_confirmation"
                    type="password"
                    label="ยืนยันรหัสผ่าน"
                    autocomplete="new-password"
                    required
                    x-model="form.password_confirmation"
                    error-bind="errors.password_confirmation"
                />
            </div>

            <x-ui.button type="submit" variant="primary" class="w-full">ถัดไป</x-ui.button>
        </fieldset>

        {{-- Step 2: ข้อมูลติดต่อและรายละเอียดบริษัท --}}
        <fieldset class="space-y-5" x-show="step === 2" x-cloak>
            <legend
                x-ref="step2Legend"
                tabindex="-1"
                class="text-foreground mb-5 text-base font-semibold focus:outline-none"
            >
                ขั้นตอนที่ 2 จาก 2: ข้อมูลติดต่อบริษัท
            </legend>

            <x-ui.input
                id="contact_phone"
                type="tel"
                label="เบอร์โทรศัพท์ติดต่อบริษัท"
                autocomplete="tel"
                inputmode="tel"
                placeholder="02-123-4567"
                maxlength="30"
                required
                x-model="form.contact_phone"
                error-bind="errors.contact_phone"
            />

            <x-ui.input
                id="website"
                type="url"
                label="เว็บไซต์บริษัท"
                hint="ไม่บังคับ — ต้องขึ้นต้นด้วย http:// หรือ https://"
                autocomplete="url"
                autocapitalize="none"
                spellcheck="false"
                placeholder="https://example.co.th"
                maxlength="255"
                x-model="form.website"
                error-bind="errors.website"
            />

            <div class="flex flex-col gap-1">
                <x-ui.textarea
                    id="description"
                    label="รายละเอียด / แนะนำบริษัท"
                    hint="ไม่บังคับ — ช่วยให้นักศึกษารู้จักบริษัทของคุณมากขึ้น"
                    rows="5"
                    maxlength="2000"
                    x-model="form.description"
                    error-bind="errors.description"
                />
                <p
                    class="text-muted-foreground self-end text-xs tabular-nums"
                    x-text="descriptionCounter"
                ></p>
            </div>

            <div class="flex flex-col-reverse gap-3 sm:flex-row">
                <x-ui.button
                    type="button"
                    variant="outline"
                    class="sm:w-auto"
                    x-on:click="back()"
                    x-bind:disabled="submitting"
                >
                    ย้อนกลับ
                </x-ui.button>
                <x-ui.button type="submit" variant="primary" class="flex-1" loading="submitting">
                    <span x-text="submitting ? 'กำลังส่งข้อมูล…' : 'ส่งข้อมูลลงทะเบียน'">
                        ส่งข้อมูลลงทะเบียน
                    </span>
                </x-ui.button>
            </div>
        </fieldset>
    </form>

    <p class="text-muted-foreground mt-6 text-center text-sm">
        มีบัญชีอยู่แล้ว?
        <a href="{{ route('login') }}" class="text-primary font-medium hover:underline">
            เข้าสู่ระบบ
        </a>
    </p>
</x-layouts.auth>
