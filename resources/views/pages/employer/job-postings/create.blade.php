{{-- สร้างประกาศงานใหม่ และโหมดคัดลอก (?from={id} — employerJobPostingForm.js อ่านค่าจาก URL เอง) --}}
<x-layouts.dashboard title="สร้างประกาศงาน — IT-Job-Path" heading="สร้างประกาศงาน" portal="employer">
    <div
        x-data="employerJobPostingForm({
            mode: 'create',
            listUrl: {{ Js::from(route('employer.job-postings.index')) }},
            createUrl: {{ Js::from(route('employer.job-postings.create')) }},
        })"
    >
        <x-employer.job-posting-form />
    </div>
</x-layouts.dashboard>
