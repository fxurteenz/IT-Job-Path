import { fetchJobRoleSkillSummary, fetchPublicJobRoles } from '../api/endpoints/jobRoles.js';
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
 * หน้าสาธารณะ /job-roles — สำรวจทักษะที่ตลาดต้องการของแต่ละกลุ่มตำแหน่งงาน
 * สัญญา API: docs/api/job-roles.md
 */

/** ช่วงเวลาวิเคราะห์ (ค่า value ตรงกับ query `period` ของ API) */
export const PERIOD_OPTIONS = [
    {
        value: 'all',
        label: 'ทั้งหมด',
        hint: 'รวมทุกเดือนที่มีข้อมูล รวมถึงเดือนปัจจุบัน',
    },
    {
        value: '1y',
        label: '12 เดือนเต็มล่าสุด',
        hint: 'นับเฉพาะ 12 เดือนที่ผ่านมาเต็มเดือน ไม่รวมเดือนปัจจุบัน',
    },
    {
        value: '6m',
        label: '6 เดือนเต็มล่าสุด',
        hint: 'นับเฉพาะ 6 เดือนที่ผ่านมาเต็มเดือน ไม่รวมเดือนปัจจุบัน',
    },
];

const DEFAULT_PERIOD = 'all';
const PERIOD_VALUES = PERIOD_OPTIONS.map((option) => option.value);

export function jobRolesExplorer() {
    return {
        // ---------- รายชื่อกลุ่มตำแหน่งงาน ----------
        rolesState: 'loading', // 'loading' | 'ready' | 'error'
        rolesErrorMessage: '',
        jobRoles: [],

        // ---------- ตัวกรอง (ฝั่ง Client) ----------
        category: '',
        q: '',

        // ---------- สรุปทักษะของตำแหน่งที่เลือก ----------
        selectedSlug: null,
        period: DEFAULT_PERIOD,
        summaryState: 'idle', // 'idle' | 'loading' | 'ready' | 'error'
        summary: null,
        summaryError: { status: null, message: '' },
        requestSeq: 0,

        periodOptions: PERIOD_OPTIONS,
        levelLegend: LEVEL_LEGEND,

        init() {
            this.readUrl();
            this.loadRoles();
        },

        // ================= Getters =================

        /** สายงานจากข้อมูล jobRoles (ไม่ซ้ำ เรียงตาม id) — ไม่หายเมื่อกดเลือกหมวด เพราะสร้างจากรายการทั้งหมด */
        get categories() {
            const categories = new Map();
            this.jobRoles.forEach((role) => {
                if (role.category?.slug && !categories.has(role.category.slug)) {
                    categories.set(role.category.slug, role.category);
                }
            });

            return [...categories.values()].sort((a, b) => (a.id ?? 0) - (b.id ?? 0));
        },

        get filteredRoles() {
            const keyword = this.q.trim().toLowerCase();

            return this.jobRoles.filter(
                (role) =>
                    (!this.category || role.category?.slug === this.category) &&
                    (!keyword || role.name.toLowerCase().includes(keyword))
            );
        },

        get hasFilters() {
            return this.category !== '' || this.q.trim() !== '';
        },

        /** ตำแหน่งที่เลือก (null เมื่อ ?role= ไม่มีอยู่ในรายการ) — ใช้ชื่อและคำอธิบายจากรายการ */
        get selectedRole() {
            return this.jobRoles.find((role) => role.slug === this.selectedSlug) ?? null;
        },

        get selectedRoleName() {
            return this.selectedRole?.name ?? this.summary?.job_role?.name ?? '';
        },

        get currentPeriod() {
            return (
                PERIOD_OPTIONS.find((option) => option.value === this.period) ?? PERIOD_OPTIONS[0]
            );
        },

        /** 200 OK แต่ยังไม่มีสถิติในช่วงเวลาที่เลือก */
        get isSummaryEmpty() {
            return (
                this.summaryState === 'ready' &&
                ((this.summary?.total_postings ?? 0) === 0 ||
                    (this.summary?.skills ?? []).length === 0)
            );
        },

        // ================= Actions =================

        selectRole(slug) {
            if (slug === this.selectedSlug && this.summaryState === 'ready') {
                return;
            }

            this.selectedSlug = slug;
            this.syncUrl();
            this.loadSummary();

            // จอเล็กแผงสรุปอยู่ใต้รายการ → เลื่อนลงไปให้เห็นผลทันที
            if (window.matchMedia?.('(max-width: 1023px)').matches) {
                this.$nextTick(() =>
                    this.$refs.summaryPanel?.scrollIntoView({ behavior: 'smooth', block: 'start' })
                );
            }
        },

        selectPeriod(period) {
            if (period === this.period || !PERIOD_VALUES.includes(period)) {
                return;
            }

            this.period = period;
            this.syncUrl();
            this.loadSummary();
        },

        selectCategory(slug) {
            this.category = slug;
            this.syncUrl();
        },

        /** ผูกกับ x-on:input ของช่องค้นหา (ค่าอยู่ใน q ผ่าน x-model) */
        onSearchInput() {
            this.syncUrl();
        },

        clearFilters() {
            this.category = '';
            this.q = '';
            this.syncUrl();
        },

        // ================= URL (?role=&period=&category=&q=) =================

        readUrl() {
            const params = new URLSearchParams(window.location.search);
            const period = params.get('period') ?? DEFAULT_PERIOD;

            this.period = PERIOD_VALUES.includes(period) ? period : DEFAULT_PERIOD;
            this.category = params.get('category') ?? '';
            this.q = params.get('q') ?? '';
            this.selectedSlug = params.get('role') || null;
        },

        syncUrl() {
            const url = new URL(window.location.href);
            const values = {
                role: this.selectedSlug ?? '',
                period: this.selectedSlug ? this.period : '',
                category: this.category,
                q: this.q.trim(),
            };

            Object.entries(values).forEach(([key, value]) => {
                if (value) {
                    url.searchParams.set(key, value);
                } else {
                    url.searchParams.delete(key);
                }
            });

            window.history.replaceState(null, '', url);
        },

        // ================= โหลดข้อมูล =================

        async loadRoles() {
            this.rolesState = 'loading';

            try {
                const response = await fetchPublicJobRoles();
                this.jobRoles = response.data ?? [];

                // category ใน URL ที่ไม่มีอยู่จริง → กลับเป็น "ทั้งหมด"
                if (this.category && !this.categories.some((item) => item.slug === this.category)) {
                    this.category = '';
                }

                this.rolesState = 'ready';

                // ไม่มี ?role= → เลือกตำแหน่งแรกของรายการที่ผ่านตัวกรองให้อัตโนมัติ
                // (?role= ที่ไม่มีอยู่จริงยังโหลดตามปกติ เพื่อแสดง Error 404 ในแผงสรุป)
                if (!this.selectedSlug) {
                    this.selectedSlug =
                        this.filteredRoles[0]?.slug ?? this.jobRoles[0]?.slug ?? null;
                }

                this.syncUrl();
                this.loadSummary();
            } catch (error) {
                this.rolesErrorMessage = userMessage(error, 'ไม่สามารถโหลดรายชื่อกลุ่มตำแหน่งงานได้');
                this.rolesState = 'error';
            }
        },

        async loadSummary() {
            if (!this.selectedSlug) {
                this.summaryState = 'idle';
                this.summary = null;

                return;
            }

            const seq = ++this.requestSeq;
            this.summaryState = 'loading';

            try {
                const response = await fetchJobRoleSkillSummary(this.selectedSlug, this.period);

                // ผู้ใช้เปลี่ยนตำแหน่ง/ช่วงเวลาไปแล้ว → ทิ้งผลลัพธ์ของคำขอเก่า
                if (seq !== this.requestSeq) {
                    return;
                }

                this.summary = response.data;
                this.summaryState = 'ready';
            } catch (error) {
                if (seq !== this.requestSeq) {
                    return;
                }

                const status = error?.status ?? null;
                this.summary = null;
                this.summaryError = {
                    status,
                    message:
                        status === 404
                            ? 'ไม่พบกลุ่มตำแหน่งงานนี้ หรือยังไม่เปิดแสดงสถิติ กรุณาเลือกตำแหน่งอื่นจากรายการ'
                            : status === 422
                              ? 'ช่วงเวลาที่เลือกไม่ถูกต้อง กรุณาเลือกช่วงเวลาใหม่'
                              : userMessage(error, 'ไม่สามารถโหลดสรุปทักษะได้'),
                };
                this.summaryState = 'error';
            }
        },

        // ================= Helper สำหรับแสดงผล =================

        formatNumber,

        demandLabel(skill) {
            return demandLabel(skill.demand_percent);
        },

        demandWidth(skill) {
            return demandWidth(skill.demand_percent);
        },

        postingRatioLabel(skill) {
            return `${formatNumber(skill.posting_count)} จาก ${formatNumber(this.summary?.total_postings)} ประกาศ`;
        },

        levelSegments(skill) {
            return levelSegments(skill.level_distribution);
        },

        distributionLabel(skill) {
            return distributionLabel(skill.level_distribution);
        },
    };
}
