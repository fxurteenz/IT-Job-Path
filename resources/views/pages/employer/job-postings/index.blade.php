<x-layouts.dashboard
    title="ประกาศงานของฉัน — IT-Job-Path"
    heading="ประกาศงานของฉัน"
    portal="employer"
>
    {{-- โครงหน้า (Ticket 4) — Ticket 5 จะแทนที่ด้วยรายการประกาศงาน + employerJobPostingList.js --}}
    <x-ui.empty-state title="รายการประกาศงานของบริษัท" icon="briefcase">
        ส่วนนี้จะแสดงประกาศงานทั้งหมดของบริษัท พร้อมตัวกรองตามสถานะและการค้นหา (อยู่ระหว่างพัฒนา)
    </x-ui.empty-state>
</x-layouts.dashboard>
