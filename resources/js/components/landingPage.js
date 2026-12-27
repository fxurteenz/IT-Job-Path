import { fetchJobRoleSkillSummary } from '../api/endpoints/jobRoles.js';
import { fetchPublicOverview } from '../api/endpoints/publicOverview.js';
import { landingFun } from './landingFun.js';
import {
    LEVEL_LEGEND,
    demandLabel,
    demandWidth,
    distributionLabel,
    formatNumber,
    levelSegments,
    userMessage,
} from '../utils/skillDemand.js';

/*
 * หน้าแรก `/` — Hero, ตัวเลขยืนยัน, สายงานยอดนิยม, ตัวอย่างข้อมูลเชิงลึก
 * ลูกเล่นแนวเกมอยู่ใน ./landingFun.js (รวมเข้ามาด้วย spread)
 * สัญญา API: docs/api/public-overview.md, docs/api/job-roles.md
 */

/** ตัวเลขยืนยันบนหน้าแรก (ลำดับการแสดงผล) */
export const STAT_ITEMS = [
    { key: 'published_postings', label: 'ประกาศงานที่เปิดรับสมัคร' },
    { key: 'approved_companies', label: 'บริษัทที่ร่วมประกาศงาน' },
    { key: 'approved_job_roles', label: 'กลุ่มตำแหน่งงาน' },
    { key: 'approved_skills', label: 'ทักษะที่ติดตาม' },
];

/** จำนวนทักษะที่แสดงในส่วนตัวอย่างข้อมูลเชิงลึก */
export const INSIGHT_SKILL_LIMIT = 3;

const COUNT_UP_DURATION_MS = 1200;

/** เหรียญอันดับ: #1 ทอง (สีเน้น 10%) — อันดับอื่นเป็นสีกลาง */
const RANK_BADGE_CLASSES = ['bg-bru-gold border-transparent shadow-bru-gold-deep'];

/** ลดการเคลื่อนไหวตามที่ผู้ใช้ตั้งค่าไว้ในระบบปฏิบัติการ */
function prefersReducedMotion() {
    return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches ?? false;
}

const MOTION_STORAGE_KEY = 'itjp:landing-motion-paused';

/** อ่าน/บันทึกการกดปุ่ม "หยุดภาพเคลื่อนไหว" (จำไว้ข้ามการเข้าเว็บ) */
function readMotionPaused() {
    try {
        return window.localStorage?.getItem(MOTION_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function saveMotionPaused(paused) {
    try {
        window.localStorage?.setItem(MOTION_STORAGE_KEY, paused ? '1' : '0');
    } catch {
        // โหมดส่วนตัว / ปิด storage — ใช้ได้แค่ในหน้านี้
    }
}

function emptyCounts() {
    return Object.fromEntries(STAT_ITEMS.map((item) => [item.key, 0]));
}

/**
 * @param {{ jobRolesUrl: string }} options URL ของหน้า /job-roles (สร้างจาก route() ใน Blade)
 */
export function landingPage({ jobRolesUrl }) {
    return {
        ...landingFun(),

        // ---------- ตัวเลขสรุป + สายงานยอดนิยม (/public/overview) ----------
        overviewState: 'loading', // 'loading' | 'ready' | 'error'
        overviewErrorMessage: '',
        overview: null,

        // ---------- ตัวอย่างข้อมูลเชิงลึก (สรุปทักษะของตำแหน่งอันดับ 1 ที่มีประกาศจริง) ----------
        // 'hidden' = ยังไม่มีตำแหน่งที่มีสถิติ → ไม่แสดงส่วนนี้ (ดีกว่าโชว์กล่องว่างบนหน้าแรก)
        insightState: 'idle', // 'idle' | 'loading' | 'ready' | 'hidden' | 'error'
        insightErrorMessage: '',
        insightRole: null,
        insightSummary: null,

        // ---------- ตัวเลขวิ่ง ----------
        displayCounts: emptyCounts(),
        statsVisible: false,
        countsAnimated: false,

        // ---------- หลอด XP ในส่วน insight (เติมตอนเลื่อนมาเห็น) ----------
        xpReady: false,

        // ---------- ปุ่มหยุดภาพเคลื่อนไหว (WCAG 2.2.2) ----------
        motionPaused: readMotionPaused(),

        search: '',

        statItems: STAT_ITEMS,
        levelLegend: LEVEL_LEGEND,

        init() {
            this.load();
            this.initFun();
        },

        toggleMotion() {
            this.motionPaused = !this.motionPaused;
            saveMotionPaused(this.motionPaused);
        },

        /** ลดการเคลื่อนไหว: ตั้งค่าที่เครื่อง หรือกดปุ่มหยุดบนหน้านี้ */
        reduceMotion() {
            return prefersReducedMotion() || this.motionPaused;
        },

        // ================= Getters =================

        get topRoles() {
            return this.overview?.top_job_roles ?? [];
        },

        /** ตำแหน่งที่ใช้ทำตัวอย่างข้อมูลเชิงลึก: อันดับแรกที่มีประกาศนับเข้าสถิติแล้ว */
        get insightCandidate() {
            return this.topRoles.find((role) => (role.total_approved_postings ?? 0) > 0) ?? null;
        },

        get insightSkills() {
            return (this.insightSummary?.skills ?? []).slice(0, INSIGHT_SKILL_LIMIT);
        },

        get insightUrl() {
            return this.insightRole ? this.roleUrl(this.insightRole) : jobRolesUrl;
        },

        // ================= Actions =================

        /** ช่องค้นหาใน Hero → ไปหน้า /job-roles พร้อม ?q= */
        submitSearch() {
            const keyword = this.search.trim();
            const url = new URL(jobRolesUrl, window.location.origin);
            if (keyword) {
                url.searchParams.set('q', keyword);
            }

            window.location.assign(url.toString());
        },

        roleUrl(role) {
            const url = new URL(jobRolesUrl, window.location.origin);
            url.searchParams.set('role', role.slug);

            return url.toString();
        },

        // ================= โหลดข้อมูล =================

        async load() {
            this.overviewState = 'loading';

            try {
                const response = await fetchPublicOverview();
                this.overview = response.data;
                this.overviewState = 'ready';
                this.maybeAnimateCounts();
                this.loadInsight();
            } catch (error) {
                this.overviewErrorMessage = userMessage(error, 'ไม่สามารถโหลดข้อมูลภาพรวมได้');
                this.overviewState = 'error';
            }
        },

        async loadInsight() {
            const role = this.insightCandidate;
            if (!role) {
                this.insightState = 'hidden';

                return;
            }

            this.insightRole = role;
            this.insightState = 'loading';

            try {
                const response = await fetchJobRoleSkillSummary(role.slug, 'all');
                this.insightSummary = response.data;
                this.insightState =
                    (response.data?.total_postings ?? 0) > 0 && this.insightSkills.length > 0
                        ? 'ready'
                        : 'hidden';
            } catch (error) {
                this.insightErrorMessage = userMessage(error, 'ไม่สามารถโหลดตัวอย่างข้อมูลทักษะได้');
                this.insightState = 'error';
            }
        },

        // ================= ตัวเลขวิ่ง (เริ่มเมื่อเลื่อนมาเห็น + ข้อมูลพร้อม) =================

        /** ผูกกับ x-init ของส่วนตัวเลข: x-init="observeStats($el)" */
        observeStats(element) {
            if (typeof IntersectionObserver === 'undefined') {
                this.statsVisible = true;
                this.maybeAnimateCounts();

                return;
            }

            const observer = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        this.statsVisible = true;
                        this.maybeAnimateCounts();
                    }
                },
                { threshold: 0.3 }
            );
            observer.observe(element);
        },

        maybeAnimateCounts() {
            if (!this.statsVisible || this.overviewState !== 'ready' || this.countsAnimated) {
                return;
            }

            this.countsAnimated = true;
            const targets = { ...emptyCounts(), ...(this.overview?.counts ?? {}) };

            if (this.reduceMotion() || typeof requestAnimationFrame === 'undefined') {
                this.displayCounts = targets;
                this.countsLanded = true;

                return;
            }

            // เริ่มนับเวลาจาก timestamp ของเฟรมแรก (ไม่ใช้ performance.now() เพราะ timestamp ของ rAF
            // อาจย้อนหลังกว่าเล็กน้อย → progress ติดลบ → ตัวเลขกระพริบเป็น -1)
            let startedAt = null;
            const step = (now) => {
                startedAt ??= now;
                const progress = Math.min(Math.max((now - startedAt) / COUNT_UP_DURATION_MS, 0), 1);
                const eased = 1 - (1 - progress) ** 3; // ease-out cubic

                this.displayCounts = Object.fromEntries(
                    STAT_ITEMS.map(({ key }) => [key, Math.round((targets[key] ?? 0) * eased)])
                );

                if (progress < 1) {
                    requestAnimationFrame(step);
                } else {
                    this.countsLanded = true; // → สกอร์บอร์ด "ติ๊ง!"
                }
            };
            requestAnimationFrame(step);
        },

        /** ค่าจริง (สำหรับโปรแกรมอ่านหน้าจอ — ไม่อ่านตัวเลขที่กำลังวิ่ง) */
        statValue(key) {
            return formatNumber(this.overview?.counts?.[key] ?? 0);
        },

        statDisplay(key) {
            return formatNumber(this.displayCounts[key] ?? 0);
        },

        // ================= Section ค่อย ๆ โผล่ตอนเลื่อนมาเห็น =================

        /**
         * ผูกกับ x-init ของ section: x-init="reveal($el)"
         * ซ่อนด้วย JS เท่านั้น (ไม่มี JS / ลดการเคลื่อนไหว → เห็นเนื้อหาทันที)
         */
        reveal(element) {
            if (this.reduceMotion() || typeof IntersectionObserver === 'undefined') {
                return;
            }

            element.classList.add(
                'transition',
                'duration-700',
                'ease-out',
                'opacity-0',
                'translate-y-6'
            );

            const observer = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        element.classList.remove('opacity-0', 'translate-y-6');
                    }
                },
                { threshold: 0.15 }
            );
            observer.observe(element);
        },

        /** ผูกกับ x-init ของรายการทักษะ: หลอด XP เริ่มว่าง แล้วเติมเมื่อเลื่อนมาเห็น */
        observeXp(element) {
            if (this.reduceMotion() || typeof IntersectionObserver === 'undefined') {
                this.xpReady = true;

                return;
            }

            const observer = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        observer.disconnect();
                        this.xpReady = true;
                    }
                },
                { threshold: 0.3 }
            );
            observer.observe(element);
        },

        // ================= Helper สำหรับแสดงผล =================

        statLabel(key) {
            return STAT_ITEMS.find((item) => item.key === key)?.label ?? '';
        },

        /** สีของระดับ 1–5 (ใช้กับป้าย LV ของระดับมัธยฐาน) */
        levelColorClass(value) {
            return LEVEL_LEGEND.find((level) => level.value === value)?.colorClass ?? 'bg-muted';
        },

        rankBadgeClass(index) {
            return RANK_BADGE_CLASSES[index] ?? 'bg-surface border-bru-line';
        },

        xpWidth(skill) {
            return this.xpReady ? demandWidth(skill.demand_percent) : '0%';
        },

        formatNumber,

        postingsLabel(role) {
            const total = role.total_approved_postings ?? 0;

            return total > 0 ? `${formatNumber(total)} ประกาศ` : 'ยังไม่มีประกาศ';
        },

        demandLabel(skill) {
            return demandLabel(skill.demand_percent);
        },

        demandWidth(skill) {
            return demandWidth(skill.demand_percent);
        },

        postingRatioLabel(skill) {
            return `${formatNumber(skill.posting_count)} จาก ${formatNumber(this.insightSummary?.total_postings)} ประกาศ`;
        },

        levelSegments(skill) {
            return levelSegments(skill.level_distribution);
        },

        distributionLabel(skill) {
            return distributionLabel(skill.level_distribution);
        },
    };
}
