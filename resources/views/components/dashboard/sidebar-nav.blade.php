@props ([
    'portal' => 'employer',
])

@php
    // route = null → เมนูที่ยังไม่มีหน้า แสดงป้าย "เร็วๆ นี้" และกดไม่ได้
    // active = ชื่อ route (string หรือ array, รองรับ wildcard) ที่ถือว่าอยู่ในเมนูนี้
    // hideForRejectedCompany = ซ่อนเมนูเมื่อบริษัทถูกปฏิเสธ (ดูสถานะจาก $store.auth ฝั่ง Alpine)
    $items = match ($portal) {
        'admin' => [
            ['label' => 'ภาพรวมระบบ', 'icon' => 'home', 'route' => 'admin.dashboard', 'active' => 'admin.dashboard*'],
            ['label' => 'บริษัทผู้ประกอบการ', 'icon' => 'building', 'route' => 'admin.companies', 'active' => 'admin.companies*'],
            ['label' => 'ประกาศรับสมัครงาน', 'icon' => 'briefcase', 'route' => 'admin.job-postings', 'active' => 'admin.job-postings*'],
            ['label' => 'ทักษะและคำพ้อง', 'icon' => 'tag', 'route' => 'admin.skills', 'active' => 'admin.skills*'],
            ['label' => 'ตำแหน่งงานและคำพ้อง', 'icon' => 'layers', 'route' => 'admin.job-roles', 'active' => 'admin.job-roles*'],
        ],
        default => [
            ['label' => 'ภาพรวม', 'icon' => 'home', 'route' => 'employer.dashboard', 'active' => 'employer.dashboard*'],
            [
                'label' => 'ประกาศงานของฉัน',
                'icon' => 'briefcase',
                'route' => 'employer.job-postings.index',
                // ไม่ใช้ wildcard employer.job-postings.* เพราะจะ active ซ้อนกับเมนู "สร้างประกาศงาน"
                'active' => ['employer.job-postings.index', 'employer.job-postings.edit'],
            ],
            [
                'label' => 'สร้างประกาศงาน',
                'icon' => 'plus-circle',
                'route' => 'employer.job-postings.create',
                'active' => 'employer.job-postings.create',
                'hideForRejectedCompany' => true,
            ],
            ['label' => 'ข้อมูลบริษัท', 'icon' => 'building', 'route' => null],
        ],
    };
@endphp

<nav aria-label="เมนูแดชบอร์ด" {{ $attributes->merge(['class' => 'px-3 py-4']) }}>
    <ul class="flex flex-col gap-1 text-sm font-medium">
        @foreach ($items as $item)
            <li
                @if ($item['hideForRejectedCompany'] ?? false)
                    x-show="$store.auth.user?.company?.status?.value !== 'rejected'"
                @endif
            >
                @if ($item['route'])
                    @php
                        $isActive = request()->routeIs(...(array) ($item['active'] ?? $item['route']));
                    @endphp

                    <a
                        href="{{ route($item['route']) }}"
                        @if ($isActive) aria-current="page" @endif
                        @class ([
                            'focus-visible:outline-ring flex min-h-11 items-center gap-3 rounded-md px-3 py-2 transition-colors focus-visible:outline-2 focus-visible:outline-offset-2',
                            'bg-secondary text-secondary-foreground' => $isActive,
                            'text-muted-foreground hover:bg-muted hover:text-foreground' => ! $isActive,
                        ])
                    >
                        <x-ui.icon :name="$item['icon']" />
                        <span>{{ $item['label'] }}</span>
                    </a>
                @else
                    <span
                        aria-disabled="true"
                        class="text-muted-foreground/70 flex min-h-11 cursor-not-allowed items-center gap-3 rounded-md px-3 py-2"
                    >
                        <x-ui.icon :name="$item['icon']" />
                        <span class="flex-1">{{ $item['label'] }}</span>
                        <x-ui.badge>เร็วๆ นี้</x-ui.badge>
                    </span>
                @endif
            </li>
        @endforeach
    </ul>
</nav>
