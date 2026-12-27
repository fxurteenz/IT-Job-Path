/*
 * ลูกเล่นแนวเกมของหน้าแรก — รวมเข้า landingPage() ด้วย spread (ห้ามใช้ getter ในไฟล์นี้ เพราะ spread จะประเมินค่าทันที)
 *
 * 1. เช็กเลเวลตัวเอง (Skill Gap Checker) + พลุกระดาษ
 * 2. ชื่อตำแหน่งงานหมุนแบบตู้สล็อตใน Hero + ปุ่มสุ่ม
 * 3. แผงม่วงเอียงตามเมาส์ + สติกเกอร์ลากเล่นได้
 * 4. สกอร์บอร์ด "ติ๊ง!" (ใช้ countsLanded — ตั้งค่าใน landingPage.maybeAnimateCounts)
 * 5. หลอด EXP ตามการเลื่อนหน้า + ป้าย LEVEL UP
 * 6. ความสำเร็จ (Achievement) ผ่าน toast store — ไม่เกิน 3 ครั้ง และไม่ซ้ำในรอบการใช้งานเดียวกัน
 *
 * ทุกอย่างที่ขยับเองเคารพ this.reduceMotion() (ตั้งค่าที่เครื่อง หรือกดปุ่ม "หยุดภาพเคลื่อนไหว")
 */

export const ACHIEVEMENTS = {
    explorer: 'ปลดล็อกความสำเร็จ: นักสำรวจข้อมูล — คุณมาถึงตัวอย่างภารกิจแล้ว',
    ready: 'ปลดล็อกความสำเร็จ: พร้อมลุยสายงาน — เลเวลของคุณผ่านเกณฑ์ครบทุกทักษะ',
    'level-up': 'ปลดล็อกความสำเร็จ: นักอ่านตัวจริง — อ่านหน้าแรกครบแล้ว LEVEL UP!',
};

const ACHIEVEMENT_STORAGE_KEY = 'itjp:landing-achievements';
const MAX_ACHIEVEMENTS = 3;
const SPOTLIGHT_INTERVAL_MS = 2600;
const LEVEL_UP_VISIBLE_MS = 2200;
const CONFETTI_PIECES = 36;
const CONFETTI_LIFETIME_MS = 3200;
const CONFETTI_COLOR_CLASSES = [
    'bg-bru-gold',
    'bg-bru-purple',
    'bg-bru-lilac-300',
    'bg-bru-gold-deep',
];

function readUnlocked() {
    try {
        const saved = JSON.parse(window.sessionStorage?.getItem(ACHIEVEMENT_STORAGE_KEY) ?? '[]');

        return Array.isArray(saved) ? saved : [];
    } catch {
        return [];
    }
}

function saveUnlocked(list) {
    try {
        window.sessionStorage?.setItem(ACHIEVEMENT_STORAGE_KEY, JSON.stringify(list));
    } catch {
        // โหมดส่วนตัว / ปิด storage — จำได้แค่ในหน้านี้
    }
}

function randomBetween(min, max) {
    return min + Math.random() * (max - min);
}

export function landingFun() {
    return {
        // ---------- 1. เช็กเลเวลตัวเอง ----------
        myLevels: {},
        readyCelebrated: false,

        // ---------- 2. ตู้สล็อตชื่อตำแหน่ง ----------
        spotlightIndex: 0,
        spotlightHold: false,
        spotlightTimer: null,

        // ---------- 4. สกอร์บอร์ดติ๊ง ----------
        countsLanded: false,

        // ---------- 5. หลอด EXP ----------
        scrollProgress: 0,
        levelUpReached: false,
        levelUpVisible: false,
        scrollFrame: null,
        scrollHandler: null,

        // ---------- 6. ความสำเร็จ ----------
        unlocked: readUnlocked(),

        initFun() {
            this.scrollHandler = () => {
                if (this.scrollFrame !== null) {
                    return;
                }

                const schedule =
                    window.requestAnimationFrame ?? ((callback) => setTimeout(callback, 16));
                this.scrollFrame = schedule(() => {
                    this.scrollFrame = null;
                    this.updateScrollProgress();
                });
            };
            if (typeof window.addEventListener === 'function') {
                window.addEventListener('scroll', this.scrollHandler, { passive: true });
                this.updateScrollProgress();
            }

            this.spotlightTimer = setInterval(() => this.autoSpotlight(), SPOTLIGHT_INTERVAL_MS);
        },

        destroy() {
            clearInterval(this.spotlightTimer);
            if (this.scrollHandler && typeof window.removeEventListener === 'function') {
                window.removeEventListener('scroll', this.scrollHandler);
            }
        },

        // ================= 1. เช็กเลเวลตัวเอง =================

        skillKey(skill) {
            return String(skill.skill_id ?? skill.slug ?? skill.name);
        },

        requiredLevel(skill) {
            return skill.median_level?.value ?? null;
        },

        myLevel(skill) {
            return this.myLevels[this.skillKey(skill)] ?? null;
        },

        setMyLevel(skill, level) {
            this.myLevels = { ...this.myLevels, [this.skillKey(skill)]: level };
            this.checkReadiness();
        },

        resetMyLevels() {
            this.myLevels = {};
            this.readyCelebrated = false;
        },

        /** 'unset' | 'na' (ไม่มีระดับให้เทียบ) | 'pass' | 'gap' */
        gapStatus(skill) {
            const required = this.requiredLevel(skill);
            const mine = this.myLevel(skill);
            if (required === null) {
                return 'na';
            }
            if (mine === null) {
                return 'unset';
            }

            return mine >= required ? 'pass' : 'gap';
        },

        gapLabel(skill) {
            const required = this.requiredLevel(skill);
            const mine = this.myLevel(skill);

            switch (this.gapStatus(skill)) {
                case 'na':
                    return 'ยังไม่มีข้อมูลระดับให้เทียบ';
                case 'unset':
                    return 'เลือกเลเวลของคุณ';
                case 'pass':
                    return mine > required
                        ? `ผ่านเกณฑ์! เกินมา ${mine - required} เลเวล`
                        : 'ผ่านเกณฑ์พอดี!';
                default:
                    return `ขาดอีก ${required - mine} เลเวล`;
            }
        },

        gapClass(skill) {
            return (
                {
                    pass: 'border-success bg-success-soft',
                    gap: 'border-warning bg-warning-soft',
                }[this.gapStatus(skill)] ?? 'border-border bg-muted text-muted-foreground'
            );
        },

        comparableSkills() {
            return this.insightSkills.filter((skill) => this.requiredLevel(skill) !== null);
        },

        readyCount() {
            return this.comparableSkills().filter((skill) => this.gapStatus(skill) === 'pass')
                .length;
        },

        checkedCount() {
            return this.comparableSkills().filter((skill) => this.myLevel(skill) !== null).length;
        },

        readinessPercent() {
            const total = this.comparableSkills().length;

            return total > 0 ? Math.round((this.readyCount() / total) * 100) : 0;
        },

        readinessLabel() {
            return `พร้อมแล้ว ${this.readyCount()} จาก ${this.comparableSkills().length} ทักษะ`;
        },

        allReady() {
            const total = this.comparableSkills().length;

            return total > 0 && this.readyCount() === total;
        },

        checkReadiness() {
            if (!this.allReady()) {
                this.readyCelebrated = false;

                return;
            }
            if (this.readyCelebrated) {
                return;
            }

            this.readyCelebrated = true;
            this.celebrate();
            this.unlock('ready');
        },

        /** พลุกระดาษ — เขียนเองด้วย DOM + CSS (ไม่ใช้ library) */
        celebrate() {
            const container = this.$refs?.confetti;
            if (!container || this.reduceMotion()) {
                return;
            }

            for (let i = 0; i < CONFETTI_PIECES; i++) {
                const piece = document.createElement('span');
                piece.className = `motion-safe:animate-confetti absolute top-0 block h-3.5 w-2 rounded-sm opacity-0 ${CONFETTI_COLOR_CLASSES[i % CONFETTI_COLOR_CLASSES.length]}`;
                piece.style.left = `${randomBetween(5, 95).toFixed(1)}%`;
                piece.style.setProperty('--confetti-x', `${randomBetween(-160, 160).toFixed(0)}px`);
                piece.style.setProperty(
                    '--confetti-r',
                    `${randomBetween(360, 1080).toFixed(0)}deg`
                );
                piece.style.animationDelay = `${randomBetween(0, 300).toFixed(0)}ms`;
                piece.style.animationDuration = `${randomBetween(1.8, 2.6).toFixed(2)}s`;
                container.appendChild(piece);
                setTimeout(() => piece.remove(), CONFETTI_LIFETIME_MS);
            }
        },

        // ================= 2. ตู้สล็อตชื่อตำแหน่ง =================

        spotlightRole() {
            const roles = this.topRoles;

            return roles.length > 0 ? roles[this.spotlightIndex % roles.length] : null;
        },

        /** ใช้เป็น x-for เพื่อให้ key เปลี่ยน → สร้าง element ใหม่ → อนิเมชันเล่นซ้ำ */
        spotlightItems() {
            const role = this.spotlightRole();

            return role ? [{ role, key: `${this.spotlightIndex}-${role.slug}` }] : [];
        },

        autoSpotlight() {
            if (this.reduceMotion() || this.spotlightHold || this.topRoles.length < 2) {
                return;
            }
            if (typeof document !== 'undefined' && document.visibilityState === 'hidden') {
                return;
            }

            this.spotlightIndex = (this.spotlightIndex + 1) % this.topRoles.length;
        },

        /** ปุ่มสุ่ม: เลือกตำแหน่งอื่นที่ไม่ซ้ำกับที่แสดงอยู่ */
        shuffleSpotlight() {
            const total = this.topRoles.length;
            if (total < 2) {
                return;
            }

            const offset = 1 + Math.floor(Math.random() * (total - 1));
            this.spotlightIndex = (this.spotlightIndex + offset) % total;
        },

        // ================= 3. แผงม่วงเอียง + สติกเกอร์ลากได้ =================

        tiltPanel(event) {
            if (event.pointerType !== 'mouse' || this.reduceMotion()) {
                return;
            }

            const panel = event.currentTarget;
            const rect = panel.getBoundingClientRect();
            if (!rect.width || !rect.height) {
                return;
            }

            const x = (event.clientX - rect.left) / rect.width - 0.5; // -0.5..0.5
            const y = (event.clientY - rect.top) / rect.height - 0.5;
            panel.style.setProperty('--tilt-x', `${(-y * 10).toFixed(2)}deg`);
            panel.style.setProperty('--tilt-y', `${(x * 12).toFixed(2)}deg`);
            panel.style.setProperty('--px', (x * 2).toFixed(3));
            panel.style.setProperty('--py', (y * 2).toFixed(3));
        },

        resetTilt(event) {
            const panel = event.currentTarget;
            for (const name of ['--tilt-x', '--tilt-y', '--px', '--py']) {
                panel.style.removeProperty(name);
            }
        },

        startDrag(event) {
            if (event.button !== 0) {
                return;
            }

            const sticker = event.currentTarget;
            const startX = event.clientX;
            const startY = event.clientY;
            sticker.setPointerCapture?.(event.pointerId);
            sticker.style.transition = 'none';
            sticker.style.scale = '1.12';
            sticker.style.cursor = 'grabbing';

            const move = (moveEvent) => {
                sticker.style.translate = `${moveEvent.clientX - startX}px ${moveEvent.clientY - startY}px`;
            };
            const release = () => {
                sticker.removeEventListener('pointermove', move);
                sticker.removeEventListener('pointerup', release);
                sticker.removeEventListener('pointercancel', release);
                // เด้งกลับที่เดิมแบบสปริง (ลดการเคลื่อนไหว → กลับทันที)
                sticker.style.transition = this.reduceMotion()
                    ? 'none'
                    : 'translate 700ms cubic-bezier(0.34, 1.8, 0.64, 1), scale 200ms ease-out';
                sticker.style.translate = '0px 0px';
                sticker.style.scale = '1';
                sticker.style.cursor = '';
            };

            sticker.addEventListener('pointermove', move);
            sticker.addEventListener('pointerup', release);
            sticker.addEventListener('pointercancel', release);
        },

        // ================= 5. หลอด EXP ตามการเลื่อนหน้า =================

        updateScrollProgress() {
            const root = document?.documentElement;
            if (!root) {
                return;
            }
            const scrollable = root.scrollHeight - window.innerHeight;
            if (scrollable <= 0) {
                this.scrollProgress = 0;

                return;
            }

            const progress = Math.min(Math.max((window.scrollY / scrollable) * 100, 0), 100);
            this.scrollProgress = progress;

            if (progress >= 98 && !this.levelUpReached) {
                this.levelUpReached = true;
                this.levelUpVisible = true;
                setTimeout(() => {
                    this.levelUpVisible = false;
                }, LEVEL_UP_VISIBLE_MS);
                this.unlock('level-up');
            }
        },

        scrollBarStyle() {
            return { transform: `scaleX(${(this.scrollProgress / 100).toFixed(4)})` };
        },

        // ================= 6. ความสำเร็จ =================

        /** ผูกกับ x-init: ปลดล็อกเมื่อ element โผล่บนจอครั้งแรก */
        unlockWhenSeen(element, id) {
            if (typeof IntersectionObserver === 'undefined') {
                return;
            }

            const observer = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        this.unlock(id);
                    }
                },
                { threshold: 0.4 }
            );
            observer.observe(element);
        },

        unlock(id) {
            if (
                !ACHIEVEMENTS[id] ||
                this.unlocked.includes(id) ||
                this.unlocked.length >= MAX_ACHIEVEMENTS
            ) {
                return false;
            }

            this.unlocked = [...this.unlocked, id];
            saveUnlocked(this.unlocked);
            this.$store?.toast?.show({ message: ACHIEVEMENTS[id], variant: 'success' });

            return true;
        },
    };
}
