<x-layouts.dashboard title="แดชบอร์ดผู้ประกอบการ — IT-Job-Path" heading="ภาพรวม" portal="employer">
    {{-- โครงหน้าเปล่า: รอเชื่อมต่อข้อมูลประกาศงานของบริษัท (/api/v1/employer/*) --}}
    <section
        aria-labelledby="dashboard-placeholder-heading"
        class="border-border bg-surface flex flex-col items-center justify-center gap-3 rounded-xl border border-dashed px-6 py-16 text-center"
    >
        <span
            class="bg-muted text-muted-foreground inline-flex size-12 items-center justify-center rounded-full"
        >
            <x-ui.icon name="inbox" class="size-6" />
        </span>
        <h2 id="dashboard-placeholder-heading" class="text-foreground text-base font-semibold">
            ยังไม่มีข้อมูลในส่วนนี้
        </h2>
        <p class="text-muted-foreground max-w-md text-sm">พื้นที่นี้จะแสดงสรุปประกาศงานและสถานะการอนุมัติของบริษัทคุณ (อยู่ระหว่างพัฒนา)</p>
    </section>
</x-layouts.dashboard>
