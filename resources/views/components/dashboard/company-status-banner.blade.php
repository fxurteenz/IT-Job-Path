{{--
    แบนเนอร์สถานะบริษัทของผู้ประกอบการ (docs/api/auth.md — ข้อตกลงข้อ 4 Post-Moderation)
    แสดงเฉพาะกรณีบริษัทถูกระงับการใช้งาน (rejected) พร้อมเหตุผล; สถานะ approved ไม่แสดงแบนเนอร์
--}}
<div {{ $attributes }} x-show="$store.auth.user?.company?.status?.value === 'rejected'" x-cloak>
    <div
        role="status"
        class="border-danger/25 bg-danger-soft flex items-start gap-3 rounded-lg border p-4"
    >
        <x-ui.icon name="alert" class="text-danger mt-0.5" />
        <div class="text-sm">
            <p class="text-danger font-semibold">บัญชีบริษัทของคุณถูกระงับการใช้งาน</p>
            <p class="text-foreground mt-1" x-show="$store.auth.user?.company?.rejection_reason">
                <span class="font-medium">เหตุผล:</span>
                <span x-text="$store.auth.user?.company?.rejection_reason"></span>
            </p>
            <p class="text-muted-foreground mt-1">คุณยังดูและลบประกาศงานเดิมได้ กรุณาติดต่อผู้ดูแลระบบเพื่อตรวจสอบและปลดระงับการใช้งาน</p>
        </div>
    </div>
</div>
