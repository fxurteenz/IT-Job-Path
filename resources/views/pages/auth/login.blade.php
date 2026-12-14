<x-layouts.auth
    title="เข้าสู่ระบบ — IT-Job-Path"
    heading="เข้าสู่ระบบ"
    subheading="สำหรับผู้ประกอบการและผู้ดูแลระบบ"
>
    <form class="space-y-5" @submit.prevent>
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
        />

        <x-ui.input
            id="password"
            name="password"
            type="password"
            label="รหัสผ่าน"
            autocomplete="current-password"
            required
        />

        <x-ui.button type="submit" variant="primary" class="w-full"> เข้าสู่ระบบ </x-ui.button>
    </form>

    <p class="text-muted-foreground mt-6 text-center text-sm">
        ยังไม่มีบัญชีผู้ประกอบการ?
        <a href="{{ route('register.employer') }}" class="text-primary font-medium hover:underline">
            ลงทะเบียนบริษัทใหม่
        </a>
    </p>
</x-layouts.auth>
