@php
    // ส่งเฉพาะ ID จาก URL ไปให้ Alpine (ห้ามดึงข้อมูลจาก DB ใน Blade — docs/fe/employer-job-postings.md ข้อ 1.1)
    $postingId = (int) request()->route('id');
@endphp

<x-layouts.dashboard title="แก้ไขประกาศงาน — IT-Job-Path" heading="แก้ไขประกาศงาน" portal="employer">
    {{--
        โครงหน้า (Ticket 4) — Ticket 6 จะแทนที่ด้วย
        x-data="employerJobPostingForm({ mode: 'edit', postingId: @js($postingId) })"
    --}}
    <div data-posting-id="{{ $postingId }}">
        <x-ui.empty-state title="ฟอร์มแก้ไขประกาศงาน" icon="briefcase">
            ส่วนนี้จะโหลดข้อมูลประกาศงานเลขที่ {{ $postingId }} มาให้แก้ไข (อยู่ระหว่างพัฒนา)
        </x-ui.empty-state>
    </div>
</x-layouts.dashboard>
