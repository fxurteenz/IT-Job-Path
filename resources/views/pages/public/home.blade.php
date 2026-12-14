<x-layouts.app title="IT-Job-Path — สำรวจทักษะและเส้นทางสายอาชีพจากข้อมูลตลาดแรงงานจริง">
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8 lg:py-16">
        <div class="grid gap-10 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7">
                <x-ui.badge variant="primary">Phase 1 Foundation Scaffold</x-ui.badge>
                <h1 class="text-foreground mt-4 text-3xl font-bold tracking-tight sm:text-4xl">
                    เชื่อมความต้องการทักษะจากผู้ประกอบการ สู่การเตรียมความพร้อมของนักศึกษา
                </h1>
                <p class="text-muted-foreground mt-4 max-w-2xl text-base">ค้นหาว่าแต่ละตำแหน่งงานในหลากหลายสายอาชีพต้องการทักษะ (Skill) อะไรและในระดับความเชี่ยวชาญใด (Level 1–5) จากข้อมูลประกาศงานจริงที่ผ่านการตรวจสอบคุณภาพแล้ว</p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <x-ui.button variant="primary" size="lg" :href="route('public.job-roles')">
                        ดูทักษะตามกลุ่มตำแหน่งงาน
                    </x-ui.button>
                    <x-ui.button variant="outline" size="lg" :href="route('public.jobs')">
                        ดูประกาศงานทั้งหมด
                    </x-ui.button>
                </div>
            </div>

            <div class="lg:col-span-5" x-data="systemStatusCard()">
                <div class="border-border bg-surface rounded-xl border p-6 shadow-sm">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-foreground text-base font-semibold">
                            สถานะการเชื่อมต่อ API (`/api/v1/health`)
                        </h2>
                        <template x-if="mockMode">
                            <x-ui.badge variant="warning">Mock Mode</x-ui.badge>
                        </template>
                    </div>

                    <div
                        x-show="state === 'loading'"
                        class="text-muted-foreground mt-4 space-y-2 text-sm"
                    >
                        <p>กำลังตรวจสอบการเชื่อมต่อกับ Backend API...</p>
                    </div>

                    <div x-cloak x-show="state === 'ready'" class="mt-4 space-y-3 text-sm">
                        <div
                            class="bg-muted/60 flex items-center justify-between rounded-lg px-3.5 py-2.5"
                        >
                            <span class="text-muted-foreground">สถานะระบบ</span>
                            <x-ui.badge variant="success">พร้อมใช้งาน (OK)</x-ui.badge>
                        </div>
                        <div
                            class="bg-muted/60 flex items-center justify-between rounded-lg px-3.5 py-2.5"
                        >
                            <span class="text-muted-foreground">เวอร์ชัน API</span>
                            <span
                                class="text-foreground font-mono font-medium"
                                x-text="health?.version"
                            ></span>
                        </div>
                        <div
                            class="bg-muted/60 flex items-center justify-between rounded-lg px-3.5 py-2.5"
                        >
                            <span class="text-muted-foreground">เวลาเซิร์ฟเวอร์</span>
                            <span
                                class="text-foreground font-mono text-xs"
                                x-text="health?.timestamp"
                            ></span>
                        </div>
                    </div>

                    <div
                        x-cloak
                        x-show="state === 'error'"
                        role="alert"
                        class="border-danger/30 bg-danger-soft text-danger mt-4 rounded-lg border p-4 text-sm"
                    >
                        <p class="font-medium" x-text="errorMessage"></p>
                        <div class="mt-3">
                            <x-ui.button variant="outline" size="sm" @click="check()">
                                ลองตรวจสอบอีกครั้ง
                            </x-ui.button>
                        </div>
                    </div>

                    <div class="border-border mt-5 flex items-center justify-between border-t pt-4">
                        <span class="text-muted-foreground text-xs">ทดสอบ UI Components พื้นฐาน</span>
                        <div class="flex items-center gap-2">
                            <x-ui.button
                                variant="secondary"
                                size="sm"
                                @click="
                                    $store.toast.show({
                                        message: 'ระบบแจ้งเตือน Toast พร้อมใช้งาน',
                                        variant: 'success',
                                    })
                                "
                            >
                                ทดสอบ Toast
                            </x-ui.button>
                            <x-ui.button
                                variant="outline"
                                size="sm"
                                @click="
                                    document.getElementById('architecture-info-modal').showModal()
                                "
                            >
                                เปิด Modal
                            </x-ui.button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-ui.modal id="architecture-info-modal" title="ขอบเขตการทำงานระหว่างทีม FE และ BE">
        <p class="text-muted-foreground text-sm">หน้าเว็บทั้งหมดในโปรเจกต์นี้ทำหน้าที่เป็น Blade Shell และใช้ Alpine.js เรียกข้อมูลผ่าน
        <code class="bg-muted text-foreground rounded px-1.5 py-0.5 font-mono text-xs">/api/v1/*</code>
        เพื่อให้ทีม Frontend และ Backend พัฒนาคู่ขนานกันได้โดยไม่แก้ไฟล์ทับกัน</p>

        <x-slot:footer>
            <form method="dialog">
                <x-ui.button type="submit" variant="primary" size="sm">รับทราบ</x-ui.button>
            </form>
        </x-slot:footer>
    </x-ui.modal>
</x-layouts.app>
