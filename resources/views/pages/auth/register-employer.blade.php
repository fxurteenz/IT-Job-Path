<x-layouts.auth
    title="ลงทะเบียนผู้ประกอบการ — IT-Job-Path"
    heading="ลงทะเบียนบริษัทผู้ประกอบการ"
    subheading="ข้อมูลบริษัทจะได้รับการตรวจสอบจากผู้ดูแลระบบก่อนเผยแพร่ประกาศงาน"
>
    <form class="space-y-5" @submit.prevent>
        <x-ui.input
            id="company_name"
            name="company_name"
            label="ชื่อบริษัท / องค์กร"
            autocomplete="organization"
            required
        />

        <x-ui.input id="name" name="name" label="ชื่อผู้ติดต่อ" autocomplete="name" required />

        <x-ui.input
            id="email"
            name="email"
            type="email"
            label="อีเมลสำหรับติดต่อ"
            autocomplete="email"
            autocorrect="off"
            autocapitalize="none"
            spellcheck="false"
            required
        />

        <x-ui.input
            id="password"
            name="password"
            type="password"
            label="รหัสผ่าน"
            hint="ความยาวอย่างน้อย 8 ตัวอักษร"
            autocomplete="new-password"
            required
        />

        <x-ui.button type="submit" variant="primary" class="w-full"> ส่งข้อมูลลงทะเบียน </x-ui.button>
    </form>

    <p class="text-muted-foreground mt-6 text-center text-sm">
        มีบัญชีอยู่แล้ว?
        <a href="{{ route('login') }}" class="text-primary font-medium hover:underline">
            เข้าสู่ระบบ
        </a>
    </p>
</x-layouts.auth>
