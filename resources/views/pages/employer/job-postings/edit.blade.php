@php
    // ส่งเฉพาะ ID จาก URL ไปให้ Alpine (ห้ามดึงข้อมูลจาก DB ใน Blade — docs/fe/employer-job-postings.md ข้อ 1.1)
    $postingId = (int) request()->route('id');
@endphp

<x-layouts.dashboard title="แก้ไขประกาศงาน — IT-Job-Path" heading="แก้ไขประกาศงาน" portal="employer">
    <div
        x-data="employerJobPostingForm({
            mode: 'edit',
            postingId: {{ Js::from($postingId) }},
            listUrl: {{ Js::from(route('employer.job-postings.index')) }},
            createUrl: {{ Js::from(route('employer.job-postings.create')) }},
        })"
    >
        <x-employer.job-posting-form />
    </div>
</x-layouts.dashboard>
