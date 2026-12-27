{{--
    หน้าแรก `/` — ธีมเกม "Skill Quest"
    Hero พื้นอ่อน + แผงม่วง (คำอธิบายเว็บ) → แถบเลเวลวิ่ง → สกอร์บอร์ด → เลือกสายอาชีพ → ตัวอย่างภารกิจ
    สี: ธีมราชภัฏบุรีรัมย์ ม่วง–เหลือง ตามหลัก 60-30-10 (ดู resources/css/app.css)
    Logic อยู่ใน resources/js/components/landingPage.js — ข้อมูลจาก API แสดงผ่าน x-text เท่านั้น
    อนิเมชันทั้งหมดใช้ motion-safe:* → ผู้ที่ตั้งค่าลดการเคลื่อนไหวจะเห็นหน้านิ่ง
--}}
<x-layouts.app title="IT-Job-Path — รู้ก่อนว่าตลาดต้องการทักษะอะไร จากประกาศงานจริง">
    {{-- ฟอนต์หัวข้อแบบเกม (ใช้เฉพาะหน้านี้) --}}
    <link
        rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Mitr:wght@500;600;700&display=swap"
    />

    @php
        // ปุ่มนูน 3 มิติ: ขอบล่างเข้มกว่าสีตัวเอง กดแล้วยุบลง
        $gameButton = 'text-bru-ink shadow-chunky inline-flex min-h-12 items-center justify-center gap-2 rounded-2xl border-2 px-6 py-3 text-base font-semibold transition duration-200 ease-out focus-visible:outline-3 focus-visible:outline-offset-3 focus-visible:outline-bru-purple focus-visible:shadow-chunky-lg motion-safe:hover:-translate-y-0.5 motion-safe:hover:shadow-chunky-lg motion-safe:focus-visible:-translate-y-0.5 active:translate-y-1 active:shadow-chunky-press';
        $buttonGold = $gameButton.' bg-bru-gold border-transparent shadow-bru-gold-deep';
        $buttonLight = $gameButton.' bg-surface border-bru-line';
        $sticker = 'border-bru-line text-bru-ink shadow-chunky-sm inline-flex items-center gap-1.5 rounded-full border-2 px-3 py-1 text-sm font-semibold';
        $goldIcon = 'bg-bru-gold text-bru-ink shadow-bru-gold-deep';
        $purpleIcon = 'bg-bru-purple text-surface shadow-bru-purple-deep';
        $statTiles = [
            ['key' => 'published_postings', 'icon' => 'briefcase', 'color' => $goldIcon, 'tilt' => '-rotate-1'],
            ['key' => 'approved_companies', 'icon' => 'building', 'color' => $purpleIcon, 'tilt' => 'rotate-1'],
            ['key' => 'approved_job_roles', 'icon' => 'layers', 'color' => $goldIcon, 'tilt' => '-rotate-1'],
            ['key' => 'approved_skills', 'icon' => 'star', 'color' => $purpleIcon, 'tilt' => 'rotate-1'],
        ];
    @endphp

    <div
        x-data="landingPage({ jobRolesUrl: {{ Js::from(route('public.job-roles')) }} })"
        x-bind:data-motion="motionPaused ? 'paused' : null"
        class="bg-bru-mist text-bru-ink overflow-x-clip"
    >
        {{-- 5. หลอด EXP ตามการเลื่อนหน้า (ตกแต่ง — ความคืบหน้าการเลื่อนไม่ใช่ข้อมูลที่ต้องอ่าน) --}}
        <div aria-hidden="true" class="pointer-events-none fixed inset-x-0 top-0 z-40 h-1.5">
            <div class="bg-bru-purple h-full origin-left" x-bind:style="scrollBarStyle()"></div>
        </div>
        <div
            aria-hidden="true"
            x-show="levelUpVisible"
            x-cloak
            class="pointer-events-none fixed top-20 left-1/2 z-50 -translate-x-1/2"
        >
            <span
                class="bg-bru-gold text-bru-ink shadow-chunky-lg shadow-bru-gold-deep font-display motion-safe:animate-pop-in inline-flex items-center gap-2 rounded-2xl px-5 py-2 text-2xl font-bold"
            >
                <x-ui.icon name="star" class="size-6" />
                LEVEL UP!
            </span>
        </div>

        {{-- 1. พลุกระดาษ (สร้างด้วย JS ตอนเลเวลผ่านเกณฑ์ครบทุกทักษะ) --}}
        <div
            x-ref="confetti"
            aria-hidden="true"
            class="pointer-events-none fixed inset-0 z-50 overflow-hidden"
        ></div>

        {{-- ===================== 1. HERO (พื้นอ่อน + แผงม่วงฝั่งขวา) ===================== --}}
        {{-- ตัวอักษรทั้งหมดอยู่บนพื้นอ่อนเพื่อความอ่านง่าย — ม่วง (30%) อยู่ที่แผงภาพประกอบเท่านั้น --}}
        <section aria-labelledby="hero-heading" class="relative">
            <div
                class="mx-auto grid max-w-7xl gap-12 px-4 pt-12 pb-16 sm:px-6 lg:grid-cols-12 lg:items-center lg:px-8 lg:pt-16 lg:pb-20"
            >
                <div class="lg:col-span-7">
                    <p class="{{ $sticker }} bg-surface motion-safe:animate-pop-in">
                        <span class="bg-bru-purple size-2 rounded-full" aria-hidden="true"></span>
                        ภารกิจสำรวจสายอาชีพจากประกาศงานจริง
                    </p>

                    <h1
                        id="hero-heading"
                        class="font-display text-bru-ink mt-6 text-4xl leading-[1.35] font-semibold sm:text-5xl lg:text-[2.75rem] xl:text-5xl"
                    >
                        <span class="motion-safe:animate-pop-in block [animation-delay:100ms]">
                            รู้ก่อนว่าตลาดต้องการ<span
                                class="bg-bru-gold shadow-chunky shadow-bru-gold-deep ml-2 inline-block -rotate-1 rounded-2xl px-3 py-0.5"
                                >ทักษะอะไร</span
                            >
                        </span>
                        <span class="motion-safe:animate-pop-in mt-3 block [animation-delay:250ms]">
                            แล้วเตรียมตัวให้ตรงจุด
                        </span>
                    </h1>

                    {{-- 2. ตู้สล็อต: ชื่อตำแหน่งงานจริงหมุนเปลี่ยน (หยุดเมื่อชี้/โฟกัส/กดหยุดภาพเคลื่อนไหว) --}}
                    <div
                        x-show="overviewState === 'ready' && topRoles.length > 0"
                        x-cloak
                        x-on:mouseenter="spotlightHold = true"
                        x-on:mouseleave="spotlightHold = false"
                        x-on:focusin="spotlightHold = true"
                        x-on:focusout="spotlightHold = false"
                        class="mt-6 flex flex-wrap items-center gap-3"
                    >
                        <span class="text-bru-ink/80 text-base">ลองดูสายงาน</span>
                        <span class="inline-flex h-12 max-w-full items-center overflow-hidden py-1">
                            <template x-for="item in spotlightItems()" :key="item.key">
                                <a
                                    x-bind:href="roleUrl(item.role)"
                                    class="group border-bru-line bg-surface shadow-chunky-sm hover:bg-muted focus-visible:outline-bru-purple motion-safe:animate-slot-in font-display inline-flex max-w-full items-center gap-2 rounded-xl border-2 px-3 py-1.5 text-lg font-semibold transition duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2"
                                >
                                    <span class="truncate" x-text="item.role.name"></span>
                                    <x-ui.icon
                                        name="arrow-right"
                                        class="size-4 shrink-0 transition-transform duration-200 ease-out motion-safe:group-hover:translate-x-1 motion-safe:group-focus-visible:translate-x-1"
                                    />
                                </a>
                            </template>
                        </span>
                        <button
                            type="button"
                            x-show="topRoles.length > 1"
                            x-on:click="shuffleSpotlight()"
                            aria-label="สุ่มสายงานอื่น"
                            title="สุ่มสายงานอื่น"
                            class="border-bru-line bg-surface shadow-chunky-sm focus-visible:outline-bru-purple active:shadow-chunky-press inline-flex size-11 cursor-pointer items-center justify-center rounded-xl border-2 transition duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 active:translate-y-0.5 motion-safe:hover:-rotate-12 motion-safe:focus-visible:-rotate-12"
                        >
                            <x-ui.icon name="refresh" class="size-5" />
                        </button>
                    </div>

                    <p class="text-bru-ink/80 mt-6 max-w-xl text-base leading-[1.8] sm:text-lg">IT-Job-Path วิเคราะห์ประกาศงานจริงว่าแต่ละตำแหน่งต้องการทักษะอะไร และต้องการระดับไหน ช่วยให้นักศึกษาวางแผนพัฒนาตัวเอง และอาจารย์ปรับการสอนให้ตรงกับตลาดแรงงาน</p>

                    {{-- ค้นหาตำแหน่งงาน → /job-roles?q= --}}
                    <form role="search" x-on:submit.prevent="submitSearch()" class="mt-8 max-w-xl">
                        <label for="hero-search" class="text-bru-ink text-base font-semibold">
                            ค้นหาตำแหน่งงานที่สนใจ
                        </label>
                        <div
                            class="border-bru-line bg-surface shadow-chunky focus-within:outline-bru-purple mt-2 flex items-center gap-2 rounded-2xl border-2 p-1.5 focus-within:outline-3 focus-within:outline-offset-3"
                        >
                            <x-ui.icon name="search" class="text-bru-ink ml-2 size-5" />
                            <input
                                id="hero-search"
                                type="search"
                                x-model="search"
                                placeholder="เช่น Backend Developer, นักบัญชี, วิศวกร"
                                autocomplete="off"
                                class="text-bru-ink placeholder:text-muted-foreground min-h-11 min-w-0 flex-1 bg-transparent text-base outline-none"
                            />
                            <button
                                type="submit"
                                class="bg-bru-purple text-surface shadow-chunky-sm shadow-bru-purple-deep focus-visible:outline-bru-purple active:shadow-chunky-press min-h-11 shrink-0 cursor-pointer rounded-xl px-5 font-semibold transition duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 active:translate-y-0.5 motion-safe:hover:-translate-y-0.5 motion-safe:focus-visible:-translate-y-0.5"
                            >
                                ค้นหา
                            </button>
                        </div>
                    </form>

                    <div class="mt-8 flex flex-wrap items-center gap-4">
                        <a href="{{ route('public.job-roles') }}" class="{{ $buttonGold }}">
                            <x-ui.icon name="star" class="size-5" />
                            เริ่มสำรวจทักษะตามสายงาน
                        </a>
                        <a href="{{ route('public.jobs') }}" class="{{ $buttonLight }}">
                            ดูประกาศงาน
                            <x-ui.icon name="arrow-right" class="size-5" />
                        </a>
                    </div>
                </div>

                {{-- แผงม่วง: ภาพประกอบตกแต่ง (ไม่ใช่ข้อมูลจริง) --}}
                <div aria-hidden="true" class="hidden lg:col-span-5 lg:block">
                    <div
                        x-on:pointermove="tiltPanel($event)"
                        x-on:pointerleave="resetTilt($event)"
                        class="bg-bru-purple bg-bru-dots shadow-chunky-lg shadow-bru-purple-deep relative isolate [transform:perspective(1000px)_rotateX(var(--tilt-x,0deg))_rotateY(var(--tilt-y,0deg))] rounded-[2rem] px-10 pt-20 pb-16 transition-transform duration-200 ease-out"
                    >
                        <span
                            class="font-display absolute top-5 left-6 z-10 [translate:calc(var(--px,0)*18px)_calc(var(--py,0)*18px)] -rotate-6 transition-[translate] duration-200 ease-out"
                        >
                            <span
                                x-on:pointerdown="startDrag($event)"
                                class="inline-block cursor-grab touch-none select-none"
                            >
                                <span
                                    class="text-bru-ink shadow-chunky shadow-bru-purple-deep bg-level-3 motion-safe:animate-float inline-block rounded-xl px-3 py-1 text-xl font-bold"
                                >
                                    LV.3
                                </span>
                            </span>
                        </span>
                        <span
                            class="font-display absolute top-4 right-6 z-10 [translate:calc(var(--px,0)*18px)_calc(var(--py,0)*18px)] rotate-12 transition-[translate] duration-200 ease-out"
                        >
                            <span
                                x-on:pointerdown="startDrag($event)"
                                class="inline-block cursor-grab touch-none select-none"
                            >
                                <span
                                    class="text-bru-ink shadow-chunky shadow-bru-purple-deep bg-level-5 motion-safe:animate-float inline-block rounded-xl px-3 py-1 text-xl font-bold [animation-delay:-3s]"
                                >
                                    LV.5
                                </span>
                            </span>
                        </span>
                        <span
                            class="text-bru-gold absolute right-8 bottom-5 [translate:calc(var(--px,0)*26px)_calc(var(--py,0)*26px)] transition-[translate] duration-200 ease-out"
                        >
                            <x-ui.icon name="star" class="motion-safe:animate-float-slow size-8" />
                        </span>

                        <div
                            class="[translate:calc(var(--px,0)*-8px)_calc(var(--py,0)*-8px)] transition-[translate] duration-200 ease-out"
                        >
                            <div class="motion-safe:animate-float-slow">
                                <div
                                    class="bg-surface text-bru-ink shadow-chunky-lg shadow-bru-purple-deep rotate-2 rounded-3xl p-6"
                                >
                                    <div class="flex items-center gap-4">
                                        <span
                                            class="bg-bru-lilac-200 shadow-chunky-sm inline-flex size-14 items-center justify-center rounded-2xl"
                                        >
                                            <x-ui.icon name="briefcase" class="size-7" />
                                        </span>
                                        <div>
                                            <p class="font-display text-xl font-semibold">ผู้เล่น: คุณ</p>
                                            <p class="text-muted-foreground text-sm">กำลังอัปสกิลสู่สายงานในฝัน</p>
                                        </div>
                                    </div>

                                    <div class="mt-6 space-y-4">
                                        @foreach ([['w-11/12', 'bg-level-4', 'LV.4'], ['w-8/12', 'bg-level-3', 'LV.3'], ['w-5/12', 'bg-level-2', 'LV.2']] as [$fill, $color, $level])
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="font-display {{ $color }} w-14 shrink-0 rounded-lg py-0.5 text-center text-sm font-bold"
                                                >
                                                    {{ $level }}
                                                </span>
                                                <div
                                                    class="border-bru-line bg-bru-mist relative h-5 flex-1 overflow-hidden rounded-full border-2"
                                                >
                                                    <div
                                                        class="bg-success relative h-full overflow-hidden rounded-full {{ $fill }}"
                                                    >
                                                        <span
                                                            class="bg-surface/50 motion-safe:animate-shine absolute inset-y-0 left-0 w-1/4 opacity-0"
                                                        ></span>
                                                    </div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <span
                            class="bg-bru-gold text-bru-ink shadow-chunky shadow-bru-gold-deep font-display absolute -bottom-5 left-8 -rotate-3 rounded-2xl px-4 py-1.5 text-lg font-semibold"
                        >
                            +XP เมื่อเรียนรู้ทักษะใหม่
                        </span>
                    </div>
                </div>

                {{-- จุดเด่น 3 ข้อ (ย้ายมาเป็นแถบใต้ Hero เพื่อให้ส่วนบนสั้นและอ่านง่าย) --}}
                <ul
                    class="border-bru-line grid gap-4 border-t-2 border-dashed pt-8 sm:grid-cols-3 lg:col-span-12"
                >
                    @foreach ([
                        ['สำหรับทุกคนทุกสาย', 'นักศึกษา อาจารย์ และผู้สนใจ ไม่จำกัดเฉพาะสาย IT'],
                        ['ข้อมูลผ่านการตรวจสอบ', 'วิเคราะห์จากประกาศที่ผู้ดูแลระบบอนุมัติแล้วเท่านั้น'],
                        ['สเกล 1–5 เดียวกัน', 'วัดระดับความเชี่ยวชาญแบบเดียวกันทุกสายงาน'],
                    ] as [$pointTitle, $pointText])
                        <li class="flex items-start gap-3">
                            <span
                                class="bg-bru-gold text-bru-ink shadow-chunky-sm shadow-bru-gold-deep inline-flex size-8 shrink-0 items-center justify-center rounded-full"
                            >
                                <x-ui.icon name="check-circle" class="size-5" />
                            </span>
                            <span class="text-base leading-relaxed">
                                <span
                                    class="text-bru-ink block font-semibold"
                                    >{{ $pointTitle }}</span
                                >
                                <span class="text-bru-ink/75">{{ $pointText }}</span>
                            </span>
                        </li>
                    @endforeach
                </ul>

                {{-- หยุดสติกเกอร์ลอย / แถบวิ่ง / แสงวาบ (WCAG 2.2.2) — จำค่าไว้ใน localStorage --}}
                <div class="hidden justify-end motion-safe:flex lg:col-span-12">
                    <button
                        type="button"
                        x-on:click="toggleMotion()"
                        class="border-bru-line bg-surface text-bru-ink shadow-chunky-sm hover:bg-muted active:shadow-chunky-press focus-visible:outline-bru-purple inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-full border-2 px-4 text-sm font-medium transition duration-200 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 active:translate-y-0.5"
                    >
                        <span x-show="!motionPaused"
                            ><x-ui.icon name="pause" class="size-4"
                        /></span>
                        <span x-show="motionPaused" x-cloak
                            ><x-ui.icon name="play" class="size-4"
                        /></span>
                        <span x-text="motionPaused ? 'เล่นภาพเคลื่อนไหว' : 'หยุดภาพเคลื่อนไหว'"
                            >หยุดภาพเคลื่อนไหว</span
                        >
                    </button>
                </div>
            </div>
        </section>

        {{-- แถบเลเวลวิ่ง: ชุดแรกให้โปรแกรมอ่านหน้าจออ่านเป็นสเกล 1–5, ชุดที่สองซ้ำเพื่อให้วิ่งต่อเนื่อง จึงซ่อนไว้ --}}
        <div
            class="border-bru-gold-deep bg-bru-gold relative z-10 -mx-4 -rotate-1 overflow-hidden border-y-4 py-3"
        >
            <div class="motion-safe:animate-marquee flex w-max hover:[animation-play-state:paused]">
                @for ($copy = 0; $copy < 2; $copy++)
                    <ul
                        class="flex shrink-0 items-center gap-8 pr-8"
                        @if ($copy === 0)
                            aria-label="สเกลระดับความเชี่ยวชาญ 1 ถึง 5"
                        @else
                            aria-hidden="true"
                        @endif
                    >
                        <template x-for="level in levelLegend" :key="level.value">
                            <li
                                class="font-display text-bru-ink flex items-center gap-3 text-lg font-semibold whitespace-nowrap"
                            >
                                <span
                                    class="border-bru-ink/25 size-4 rounded border-2"
                                    x-bind:class="level.colorClass"
                                    aria-hidden="true"
                                ></span>
                                <span x-text="'LV.' + level.value + ' ' + level.shortLabel"></span>
                                <x-ui.icon name="star" class="size-5" />
                            </li>
                        </template>
                    </ul>
                @endfor
            </div>
        </div>

        <div class="bg-bru-grid">
            {{-- ===================== 2. สกอร์บอร์ด ===================== --}}
            <section
                aria-labelledby="stats-heading"
                class="mx-auto max-w-7xl px-4 pt-16 sm:px-6 lg:px-8 lg:pt-20"
            >
                <div class="flex flex-wrap items-center gap-3">
                    <span
                        class="bg-bru-purple text-surface shadow-chunky-sm shadow-bru-purple-deep inline-flex size-10 items-center justify-center rounded-xl"
                        aria-hidden="true"
                    >
                        <x-ui.icon name="star" class="size-5" />
                    </span>
                    <h2 id="stats-heading" class="font-display text-2xl font-bold sm:text-3xl">
                        สกอร์บอร์ดตลาดงานตอนนี้
                    </h2>
                </div>

                <div x-init="observeStats($el)" class="mt-6">
                    {{-- Error (ใช้ร่วมกับส่วนสายงาน เพราะมาจาก API เดียวกัน) --}}
                    <div
                        x-show="overviewState === 'error'"
                        x-cloak
                        role="alert"
                        class="border-bru-line bg-surface shadow-chunky flex flex-col items-center gap-3 rounded-3xl border-2 p-6 text-center sm:flex-row sm:justify-between sm:text-left"
                    >
                        <div class="flex items-start gap-3">
                            <x-ui.icon name="alert" class="text-danger mt-0.5 size-6" />
                            <div>
                                <p class="font-display text-lg font-semibold">โหลดข้อมูลภาพรวมไม่สำเร็จ</p>
                                <p
                                    class="text-muted-foreground text-sm"
                                    x-text="overviewErrorMessage"
                                ></p>
                            </div>
                        </div>
                        <button
                            type="button"
                            x-on:click="load()"
                            class="{{ $buttonGold }} min-h-10 px-4 py-2 text-sm"
                        >
                            <x-ui.icon name="refresh" class="size-4" />
                            ลองใหม่
                        </button>
                    </div>

                    <dl
                        x-show="overviewState !== 'error'"
                        class="grid grid-cols-2 gap-4 sm:gap-6 lg:grid-cols-4"
                    >
                        @foreach ($statTiles as $tile)
                            <div
                                class="border-bru-line bg-surface shadow-chunky {{ $tile['tilt'] }} flex flex-col items-start gap-1 rounded-3xl border-2 p-4 sm:p-6"
                            >
                                <span
                                    class="{{ $tile['color'] }} shadow-chunky-sm order-1 mb-2 inline-flex size-11 items-center justify-center rounded-2xl"
                                    aria-hidden="true"
                                >
                                    <x-ui.icon :name="$tile['icon']" class="size-5" />
                                </span>
                                <dt
                                    class="order-3 text-sm font-medium"
                                    x-text="statLabel('{{ $tile['key'] }}')"
                                ></dt>
                                <dd
                                    class="font-display order-2 text-4xl font-bold tabular-nums sm:text-5xl"
                                >
                                    <span
                                        x-show="overviewState === 'loading'"
                                        class="bg-muted inline-block h-10 w-16 animate-pulse rounded-lg align-middle"
                                    ></span>
                                    <span
                                        x-show="overviewState === 'ready'"
                                        x-cloak
                                        class="relative inline-block"
                                        x-bind:class="
                                            countsLanded ? 'motion-safe:animate-ding' : ''
                                        "
                                        style="animation-delay: {{ $loop->index * 120 }}ms"
                                    >
                                        <span
                                            aria-hidden="true"
                                            x-text="statDisplay('{{ $tile['key'] }}')"
                                        ></span>
                                        <span
                                            class="sr-only"
                                            x-text="statValue('{{ $tile['key'] }}')"
                                        ></span>
                                        <template x-if="countsLanded">
                                            <span
                                                aria-hidden="true"
                                                class="pointer-events-none absolute inset-0"
                                            >
                                                @foreach ([[-36, -26], [36, -28], [-32, 24], [34, 22]] as [$sparkX, $sparkY])
                                                    <span
                                                        class="text-bru-gold motion-safe:animate-sparkle absolute top-1/2 left-1/2 opacity-0"
                                                        style="--sx: {{ $sparkX }}px; --sy: {{ $sparkY }}px; animation-delay: {{ $loop->parent->index * 120 + 150 }}ms"
                                                    >
                                                        <x-ui.icon name="star" class="size-4" />
                                                    </span>
                                                @endforeach
                                            </span>
                                        </template>
                                    </span>
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                    <p
                        x-show="overviewState === 'loading'"
                        role="status"
                        class="sr-only"
                    >กำลังโหลดตัวเลขภาพรวม…</p>
                </div>
            </section>

            {{-- ===================== 3. เลือกสายอาชีพ ===================== --}}
            <section
                x-show="overviewState !== 'error'"
                x-init="reveal($el)"
                aria-labelledby="top-roles-heading"
                class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8 lg:py-24"
            >
                <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <p class="{{ $sticker }} bg-surface">แนะนำสายงาน</p>
                        <h2
                            id="top-roles-heading"
                            class="font-display mt-4 text-3xl font-bold sm:text-4xl"
                        >
                            เลือกสายอาชีพที่ตลาดกำลังตามหา
                        </h2>
                        <p class="text-muted-foreground mt-2 max-w-2xl">จัดอันดับจากจำนวนประกาศงานที่ผ่านการตรวจสอบ กดเลือกสายงานเพื่อดูว่าต้องเก็บทักษะอะไรบ้าง</p>
                    </div>
                    <a
                        href="{{ route('public.job-roles') }}"
                        class="{{ $buttonLight }} min-h-10 shrink-0 self-start px-4 py-2 text-sm sm:self-auto"
                    >
                        ดูทุกกลุ่มตำแหน่งงาน
                        <x-ui.icon name="arrow-right" class="size-4" />
                    </a>
                </div>

                {{-- Loading --}}
                <ul
                    x-show="overviewState === 'loading'"
                    aria-hidden="true"
                    class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                >
                    @for ($i = 0; $i < 6; $i++)
                        <li
                            class="border-bru-line bg-surface animate-pulse overflow-hidden rounded-3xl border-2"
                        >
                            <div class="bg-muted h-20"></div>
                            <div class="p-5">
                                <div class="bg-muted h-6 w-2/3 rounded"></div>
                                <div class="bg-muted mt-3 h-4 w-full rounded"></div>
                                <div class="bg-muted mt-2 h-4 w-4/5 rounded"></div>
                                <div class="bg-muted mt-6 h-7 w-24 rounded-full"></div>
                            </div>
                        </li>
                    @endfor
                </ul>

                {{-- Empty --}}
                <div
                    x-show="overviewState === 'ready' && topRoles.length === 0"
                    x-cloak
                    class="mt-10"
                >
                    <x-ui.empty-state
                        title="ยังไม่มีข้อมูลกลุ่มตำแหน่งงาน"
                        icon="briefcase"
                        class="border-bru-line shadow-chunky border-2"
                    >
                        เมื่อมีประกาศงานที่ผ่านการตรวจสอบแล้ว สายงานยอดนิยมจะแสดงที่นี่
                    </x-ui.empty-state>
                </div>

                {{-- Ready --}}
                <ol
                    x-show="overviewState === 'ready' && topRoles.length > 0"
                    x-cloak
                    class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <template x-for="(role, index) in topRoles" :key="role.slug">
                        <li>
                            <a
                                x-bind:href="roleUrl(role)"
                                class="group border-bru-line bg-surface shadow-chunky focus-visible:outline-bru-purple motion-safe:hover:shadow-chunky-lg focus-visible:shadow-chunky-lg active:shadow-chunky-press relative flex h-full flex-col overflow-hidden rounded-3xl border-2 transition duration-200 ease-out focus-visible:outline-3 focus-visible:outline-offset-3 active:translate-y-1 motion-safe:hover:-translate-y-1.5 motion-safe:hover:-rotate-1 motion-safe:focus-visible:-translate-y-1.5 motion-safe:focus-visible:-rotate-1"
                            >
                                <div
                                    class="border-bru-line bg-bru-mist relative flex h-20 items-start justify-between gap-3 border-b-2 p-4"
                                >
                                    <span
                                        class="border-bru-line bg-surface truncate rounded-full border-2 px-3 py-0.5 text-xs font-semibold"
                                        x-text="role.category?.name"
                                    ></span>
                                    <span
                                        class="font-display shadow-chunky-sm inline-flex size-12 shrink-0 rotate-6 items-center justify-center rounded-full border-2 text-lg font-bold transition-transform duration-200 ease-out motion-safe:group-hover:rotate-[20deg] motion-safe:group-focus-visible:rotate-[20deg]"
                                        x-bind:class="rankBadgeClass(index)"
                                        x-text="'#' + (index + 1)"
                                    ></span>
                                    {{-- แสงวาบตอนชี้ --}}
                                    <span
                                        aria-hidden="true"
                                        class="bg-surface/50 motion-safe:group-hover:animate-sweep motion-safe:group-focus-visible:animate-sweep pointer-events-none absolute inset-y-0 left-0 w-1/4 opacity-0"
                                    ></span>
                                </div>
                                <div class="flex flex-1 flex-col p-5">
                                    <h3
                                        class="font-display text-xl font-semibold break-words"
                                        x-text="role.name"
                                    ></h3>
                                    <p
                                        x-show="role.description"
                                        class="text-muted-foreground mt-2 line-clamp-2 text-sm"
                                        x-text="role.description"
                                    ></p>
                                    <div
                                        class="mt-auto flex items-center justify-between gap-3 pt-5"
                                    >
                                        <span
                                            x-bind:class="
                                                role.total_approved_postings > 0
                                                    ? 'bg-success-soft border-success/40'
                                                    : 'bg-muted text-muted-foreground border-border'
                                            "
                                            class="rounded-full border-2 px-3 py-1 text-xs font-semibold tabular-nums"
                                            x-text="postingsLabel(role)"
                                        ></span>
                                        <span
                                            class="inline-flex items-center gap-2 text-sm font-semibold"
                                        >
                                            เลือกสายนี้
                                            <span
                                                class="bg-bru-gold text-bru-ink shadow-chunky-sm shadow-bru-gold-deep inline-flex size-8 items-center justify-center rounded-full transition-transform duration-200 ease-out motion-safe:group-hover:translate-x-1 motion-safe:group-focus-visible:translate-x-1"
                                            >
                                                <x-ui.icon name="arrow-right" class="size-4" />
                                            </span>
                                        </span>
                                    </div>
                                </div>
                            </a>
                        </li>
                    </template>
                </ol>
            </section>
        </div>

        {{-- ===================== 4. ตัวอย่างภารกิจ (ข้อมูลเชิงลึก) ===================== --}}
        <section
            x-show="
                overviewState === 'ready' && insightState !== 'idle' && insightState !== 'hidden'
            "
            x-cloak
            x-init="
                reveal($el);
                unlockWhenSeen($el, 'explorer');
            "
            aria-labelledby="insight-heading"
            class="border-bru-line bg-surface border-y-2"
        >
            <div
                class="mx-auto grid max-w-7xl gap-10 px-4 py-16 sm:px-6 lg:grid-cols-12 lg:px-8 lg:py-24"
            >
                <div class="lg:col-span-5">
                    <p class="{{ $sticker }} bg-surface">ตัวอย่างภารกิจ</p>
                    <h2
                        id="insight-heading"
                        class="font-display mt-4 text-3xl leading-snug font-bold sm:text-4xl"
                    >
                        <span
                            class="text-bru-purple decoration-bru-gold underline decoration-4 underline-offset-8"
                            x-text="insightRole?.name ?? 'ตำแหน่งงานยอดนิยม'"
                        ></span>
                        ต้องการทักษะอะไร?
                    </h2>
                    <p class="text-muted-foreground mt-4">วิเคราะห์จากประกาศงาน
                    <span class="text-bru-purple font-bold" x-text="formatNumber(
                                insightSummary?.total_postings
                            )"></span>
                    ประกาศ — หลอด XP บอกว่าทักษะไหนถูกเรียกหามากที่สุด และเลเวลบอกว่าส่วนใหญ่ต้องการระดับเท่าไร</p>

                    <ul
                        class="mt-6 grid grid-cols-1 gap-2 sm:grid-cols-2"
                        aria-label="ความหมายของสีระดับ 1 ถึง 5"
                    >
                        <template x-for="level in levelLegend" :key="level.value">
                            <li class="flex items-center gap-2 text-sm">
                                <span
                                    class="border-bru-ink/25 size-3.5 shrink-0 rounded-sm border"
                                    x-bind:class="level.colorClass"
                                    aria-hidden="true"
                                ></span>
                                <span x-text="level.label"></span>
                            </li>
                        </template>
                    </ul>

                    <a href="#" x-bind:href="insightUrl" class="{{ $buttonGold }} mt-8">
                        ดูข้อมูลทั้งหมดของตำแหน่งนี้
                        <x-ui.icon name="arrow-right" class="size-5" />
                    </a>
                </div>

                <div class="lg:col-span-7">
                    {{-- Loading --}}
                    <div x-show="insightState === 'loading'">
                        <p role="status" class="sr-only">กำลังโหลดตัวอย่างข้อมูลทักษะ…</p>
                        <ul aria-hidden="true" class="space-y-5">
                            @for ($i = 0; $i < 3; $i++)
                                <li
                                    class="border-bru-line bg-surface animate-pulse rounded-3xl border-2 p-5"
                                >
                                    <div class="flex justify-between gap-4">
                                        <div class="bg-muted h-6 w-1/3 rounded"></div>
                                        <div class="bg-muted h-8 w-16 rounded-lg"></div>
                                    </div>
                                    <div class="bg-muted mt-5 h-5 w-full rounded-full"></div>
                                    <div class="bg-muted mt-4 h-5 w-full rounded-full"></div>
                                </li>
                            @endfor
                        </ul>
                    </div>

                    {{-- Error --}}
                    <div
                        x-show="insightState === 'error'"
                        x-cloak
                        role="alert"
                        class="border-bru-line bg-surface text-bru-ink shadow-chunky flex flex-col items-center gap-3 rounded-3xl border-2 px-6 py-10 text-center"
                    >
                        <x-ui.icon name="alert" class="text-danger size-8" />
                        <p class="font-display text-lg font-semibold">โหลดตัวอย่างข้อมูลทักษะไม่สำเร็จ</p>
                        <p class="text-muted-foreground text-sm" x-text="insightErrorMessage"></p>
                        <button
                            type="button"
                            x-on:click="loadInsight()"
                            class="{{ $buttonGold }} min-h-10 px-4 py-2 text-sm"
                        >
                            <x-ui.icon name="refresh" class="size-4" />
                            ลองใหม่
                        </button>
                    </div>

                    {{-- Ready --}}
                    <ol
                        x-show="insightState === 'ready'"
                        x-cloak
                        x-init="observeXp($el)"
                        class="space-y-5"
                    >
                        <template
                            x-for="(skill, index) in insightSkills"
                            :key="skill.skill_id ?? skill.slug"
                        >
                            <li
                                class="border-bru-line bg-surface text-bru-ink shadow-chunky rounded-3xl border-2 p-5"
                            >
                                <article
                                    x-bind:aria-labelledby="'insight-skill-' + index"
                                    class="space-y-4"
                                >
                                    <div class="flex items-start justify-between gap-4">
                                        <div class="flex min-w-0 items-start gap-3">
                                            <span
                                                class="bg-muted font-display inline-flex size-9 shrink-0 items-center justify-center rounded-xl font-bold"
                                                aria-hidden="true"
                                                x-text="index + 1"
                                            ></span>
                                            <div class="min-w-0">
                                                <h3
                                                    x-bind:id="'insight-skill-' + index"
                                                    class="font-display text-lg font-semibold break-words"
                                                    x-text="skill.name"
                                                ></h3>
                                                <p
                                                    class="text-muted-foreground text-xs"
                                                    x-text="skill.category_name"
                                                ></p>
                                            </div>
                                        </div>
                                        <div
                                            class="flex shrink-0 flex-col items-end gap-1 text-right"
                                        >
                                            <span
                                                class="font-display shadow-chunky-sm rotate-3 rounded-xl px-3 py-0.5 text-xl font-bold"
                                                x-bind:class="
                                                    levelColorClass(skill.median_level?.value)
                                                "
                                                x-text="'LV.' + (skill.median_level?.value ?? '-')"
                                                aria-hidden="true"
                                            ></span>
                                            <span class="text-muted-foreground max-w-40 text-xs">
                                                ระดับมัธยฐาน:
                                                <span
                                                    class="text-bru-ink font-medium"
                                                    x-text="skill.median_level?.label"
                                                ></span>
                                            </span>
                                        </div>
                                    </div>

                                    <div>
                                        <div
                                            class="flex flex-wrap items-baseline justify-between gap-x-3 text-sm"
                                        >
                                            <span class="font-medium">อัตราความต้องการ</span>
                                            <span>
                                                <span
                                                    class="font-display text-base font-bold tabular-nums"
                                                    x-text="demandLabel(skill)"
                                                ></span>
                                                <span
                                                    class="text-muted-foreground text-xs"
                                                    x-text="'(' + postingRatioLabel(skill) + ')'"
                                                ></span>
                                            </span>
                                        </div>
                                        <div
                                            class="border-bru-line bg-bru-mist mt-1.5 h-5 overflow-hidden rounded-full border-2"
                                            aria-hidden="true"
                                        >
                                            <div
                                                class="bg-success relative h-full overflow-hidden rounded-full transition-[width] duration-1000 ease-out"
                                                x-bind:style="{ width: xpWidth(skill) }"
                                            >
                                                <span
                                                    class="bg-surface/40 motion-safe:animate-shine absolute inset-y-0 left-0 w-1/4 opacity-0"
                                                ></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <p class="text-sm font-medium">การกระจายระดับความเชี่ยวชาญที่ต้องการ</p>
                                        <div
                                            role="img"
                                            x-bind:aria-label="
                                                'การกระจายระดับ: ' + distributionLabel(skill)
                                            "
                                            class="border-bru-line bg-surface mt-1.5 flex h-5 gap-0.5 overflow-hidden rounded-full border-2"
                                        >
                                            <template
                                                x-for="segment in levelSegments(skill)"
                                                :key="segment.level"
                                            >
                                                <div
                                                    x-show="segment.count > 0"
                                                    x-bind:class="segment.colorClass"
                                                    x-bind:style="{ width: segment.width }"
                                                    x-bind:title="
                                                        segment.label +
                                                        ': ' +
                                                        formatNumber(segment.count) +
                                                        ' ประกาศ'
                                                    "
                                                    class="h-full"
                                                ></div>
                                            </template>
                                        </div>
                                        <ul
                                            class="mt-2 grid grid-cols-5 gap-1 text-xs"
                                            aria-hidden="true"
                                        >
                                            <template
                                                x-for="segment in levelSegments(skill)"
                                                :key="segment.level"
                                            >
                                                <li
                                                    class="flex flex-col items-center gap-0.5 sm:flex-row sm:justify-center sm:gap-1.5"
                                                >
                                                    <span class="flex items-center gap-1">
                                                        <span
                                                            class="border-bru-ink/25 size-2.5 shrink-0 rounded-sm border"
                                                            x-bind:class="segment.colorClass"
                                                        ></span>
                                                        <span
                                                            class="text-muted-foreground"
                                                            x-text="'LV.' + segment.level"
                                                        ></span>
                                                    </span>
                                                    <span
                                                        class="font-semibold tabular-nums"
                                                        x-text="formatNumber(segment.count)"
                                                    ></span>
                                                </li>
                                            </template>
                                        </ul>
                                    </div>
                                    {{-- 1. เช็กเลเวลตัวเอง: เลือกเลเวล → เทียบกับระดับมัธยฐานที่ตลาดต้องการ --}}
                                    <fieldset
                                        x-show="requiredLevel(skill) !== null"
                                        class="border-bru-line border-t-2 border-dashed pt-4"
                                    >
                                        <legend
                                            class="sr-only"
                                            x-text="'เลเวลของคุณในทักษะ ' + skill.name"
                                        ></legend>
                                        <div
                                            class="flex flex-wrap items-center justify-between gap-2"
                                        >
                                            <p class="text-sm font-semibold" aria-hidden="true">เลเวลของคุณ</p>
                                            <p
                                                aria-live="polite"
                                                class="rounded-full border-2 px-3 py-0.5 text-sm font-semibold"
                                                x-bind:class="gapClass(skill)"
                                                x-text="gapLabel(skill)"
                                            ></p>
                                        </div>
                                        <div class="mt-2 grid grid-cols-5 gap-2">
                                            <template
                                                x-for="level in levelLegend"
                                                :key="level.value"
                                            >
                                                <span class="relative">
                                                    <input
                                                        type="radio"
                                                        class="peer sr-only"
                                                        x-bind:id="
                                                            'my-level-' + index + '-' + level.value
                                                        "
                                                        x-bind:name="'my-level-' + index"
                                                        x-bind:value="level.value"
                                                        x-bind:checked="
                                                            myLevel(skill) === level.value
                                                        "
                                                        x-on:change="setMyLevel(skill, level.value)"
                                                    />
                                                    <label
                                                        x-bind:for="
                                                            'my-level-' + index + '-' + level.value
                                                        "
                                                        class="border-bru-line bg-surface shadow-chunky-sm hover:bg-muted peer-checked:border-bru-purple peer-checked:bg-bru-purple peer-checked:text-surface peer-checked:shadow-bru-purple-deep active:shadow-chunky-press peer-focus-visible:outline-bru-purple font-display flex min-h-11 cursor-pointer items-center justify-center rounded-xl border-2 text-base font-semibold transition duration-200 ease-out peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 active:translate-y-0.5"
                                                    >
                                                        <span x-text="'LV.' + level.value"></span>
                                                        <span
                                                            class="sr-only"
                                                            x-text="
                                                                ' ' +
                                                                level.shortLabel +
                                                                (requiredLevel(skill) ===
                                                                level.value
                                                                    ? ' (ระดับที่ตลาดต้องการ)'
                                                                    : '')
                                                            "
                                                        ></span>
                                                    </label>
                                                    {{-- ธงเป้าหมาย: ระดับที่ตลาดต้องการ --}}
                                                    <span
                                                        x-show="
                                                            requiredLevel(skill) === level.value
                                                        "
                                                        aria-hidden="true"
                                                        class="bg-bru-gold text-bru-ink shadow-chunky-sm shadow-bru-gold-deep pointer-events-none absolute -top-2.5 -right-1.5 inline-flex size-6 items-center justify-center rounded-full"
                                                    >
                                                        <x-ui.icon name="star" class="size-3.5" />
                                                    </span>
                                                </span>
                                            </template>
                                        </div>
                                    </fieldset>
                                </article>
                            </li>
                        </template>
                    </ol>
                    {{-- 1. สรุปความพร้อม + พลุเมื่อผ่านครบ --}}
                    <div
                        x-show="insightState === 'ready' && comparableSkills().length > 0"
                        x-cloak
                        class="border-bru-line bg-surface shadow-chunky mt-6 rounded-3xl border-2 p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <p class="font-display text-lg font-semibold">ความพร้อมของคุณสำหรับสายนี้</p>
                            <button
                                type="button"
                                x-show="checkedCount() > 0"
                                x-on:click="resetMyLevels()"
                                class="text-bru-purple focus-visible:outline-bru-purple cursor-pointer rounded text-sm font-semibold underline underline-offset-4 focus-visible:outline-2 focus-visible:outline-offset-2"
                            >
                                เริ่มใหม่
                            </button>
                        </div>
                        <div
                            aria-hidden="true"
                            class="border-bru-line bg-bru-mist mt-3 h-5 overflow-hidden rounded-full border-2"
                        >
                            <div
                                class="bg-bru-purple h-full rounded-full transition-[width] duration-700 ease-out"
                                x-bind:style="{ width: readinessPercent() + '%' }"
                            ></div>
                        </div>
                        <p class="mt-2 text-sm font-medium" x-text="readinessLabel()"></p>
                        <p
                            x-show="checkedCount() === 0"
                            class="text-bru-ink/75 mt-1 text-sm"
                        >เลือกเลเวลของคุณในแต่ละทักษะด้านบน ป้ายดาวสีเหลืองคือระดับที่ตลาดต้องการ</p>
                        <p
                            x-show="allReady()"
                            x-cloak
                            class="bg-bru-gold shadow-chunky-sm shadow-bru-gold-deep font-display motion-safe:animate-pop-in mt-3 inline-flex items-center gap-2 rounded-xl px-3 py-1 text-lg font-semibold"
                        >พร้อมลุยสายนี้!</p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</x-layouts.app>
