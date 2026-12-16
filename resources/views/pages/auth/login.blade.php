<x-layouts.auth
    title="เข้าสู่ระบบ — IT-Job-Path"
    heading="เข้าสู่ระบบ"
    subheading="สำหรับผู้ประกอบการและผู้ดูแลระบบ"
>
    <form
        class="space-y-5"
        novalidate
        x-data="loginForm({
            redirects: {{ Js::from([
                'employer' => route('employer.dashboard'),
                'admin' => route('admin.dashboard'),
                'default' => route('home'),
            ]) }},
        })"
        x-on:submit.prevent="submit"
    >
        <div
            x-show="formError"
            x-cloak
            role="alert"
            class="border-danger/25 bg-danger-soft text-danger rounded-md border px-4 py-3 text-sm"
            x-text="formError"
        ></div>

        <x-ui.input
            id="email"
            name="email"
            type="email"
            label="อีเมล"
            autocomplete="username"
            autocorrect="off"
            autocapitalize="none"
            spellcheck="false"
            placeholder="name@company.co.th"
            required
            x-model="form.email"
            error-bind="errors.email"
        />

        <x-ui.input
            id="password"
            name="password"
            type="password"
            label="รหัสผ่าน"
            autocomplete="current-password"
            required
            x-model="form.password"
            error-bind="errors.password"
        />

        <div class="flex items-center gap-2.5">
            <input
                id="remember"
                name="remember"
                type="checkbox"
                class="border-input accent-primary size-4 rounded"
                x-model="form.remember"
            />
            <label for="remember" class="text-foreground text-sm">จดจำการเข้าสู่ระบบ</label>
        </div>

        <x-ui.button type="submit" variant="primary" class="w-full" loading="submitting">
            <span x-text="submitting ? 'กำลังเข้าสู่ระบบ…' : 'เข้าสู่ระบบ'">เข้าสู่ระบบ</span>
        </x-ui.button>
    </form>

    <p class="text-muted-foreground mt-6 text-center text-sm">
        ยังไม่มีบัญชีผู้ประกอบการ?
        <a href="{{ route('register.employer') }}" class="text-primary font-medium hover:underline">
            ลงทะเบียนบริษัทใหม่
        </a>
    </p>
</x-layouts.auth>
