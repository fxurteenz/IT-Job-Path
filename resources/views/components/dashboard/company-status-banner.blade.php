{{--
    แบนเนอร์สถานะบริษัทของผู้ประกอบการ (docs/api/auth.md — ข้อตกลงข้อ 4)
    pending → แจ้งว่ารอตรวจสอบ, rejected → แจ้งเหตุผลที่ไม่อนุมัติ, approved → ไม่แสดง
--}}
<div {{ $attributes }}>
    <div
        x-show="$store.auth.user?.company?.status?.value === 'pending'"
        x-cloak
        role="status"
        class="border-warning/35 bg-warning-soft flex items-start gap-3 rounded-lg border p-4"
    >
        <x-ui.icon name="clock" class="text-warning mt-0.5" />
        <div class="text-sm">
            <p class="text-foreground font-semibold">บริษัทของคุณอยู่ระหว่างรอผู้ดูแลระบบตรวจสอบ</p>
            <p class="text-muted-foreground mt-1">คุณใช้งานแดชบอร์ดได้ตามปกติ และจะส่งประกาศงานได้หลังจากบริษัทได้รับการอนุมัติแล้ว</p>
        </div>
    </div>

    <div
        x-show="$store.auth.user?.company?.status?.value === 'rejected'"
        x-cloak
        role="status"
        class="border-danger/25 bg-danger-soft flex items-start gap-3 rounded-lg border p-4"
    >
        <x-ui.icon name="alert" class="text-danger mt-0.5" />
        <div class="text-sm">
            <p class="text-danger font-semibold">ข้อมูลบริษัทของคุณไม่ผ่านการอนุมัติ</p>
            <p class="text-foreground mt-1" x-show="$store.auth.user?.company?.rejection_reason">
                <span class="font-medium">เหตุผล:</span>
                <span x-text="$store.auth.user?.company?.rejection_reason"></span>
            </p>
            <p class="text-muted-foreground mt-1">กรุณาติดต่อผู้ดูแลระบบเพื่อแก้ไขข้อมูลบริษัท</p>
        </div>
    </div>
</div>
