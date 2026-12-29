import { getAdminOverview, recalculateAdminStats } from '../api/endpoints/admin.js';
import { formatThaiDate } from '../utils/jobPosting.js';

/*
 * ป้ายสถานะฝั่ง FE: ใช้คำเดียวกับหน้า /admin/companies และ /admin/job-postings
 * (API ส่ง label ของ rejected เป็น "ไม่อนุมัติ" ซึ่งไม่ตรงกับความหมายแบบ Post-Moderation)
 */
const COMPANY_STATUS_LABELS = {
    approved: 'ใช้งานปกติ',
    rejected: 'ถูกระงับ',
};

const COMPANY_STATUS_VARIANTS = {
    approved: 'success',
    rejected: 'danger',
};

const POSTING_STATUS_LABELS = {
    approved: 'เผยแพร่แล้ว',
    closed: 'ปิดรับสมัคร',
    rejected: 'ถูกถอดถอน',
};

const POSTING_STATUS_VARIANTS = {
    approved: 'success',
    closed: 'neutral',
    rejected: 'danger',
};

const numberFormatter = new Intl.NumberFormat('th-TH');

/**
 * หน้าภาพรวมระบบของผู้ดูแล — /admin
 * สัญญา API: docs/api/admin.md หมวดที่ 1 (GET /admin/overview, POST /admin/stats/recalculate)
 *
 * การคำนวณสถิติใหม่ไม่ขึ้นกับ state ของภาพรวม จึงสั่งได้แม้โหลดภาพรวมไม่สำเร็จ
 *
 * @param {{ companiesUrl?: string, jobPostingsUrl?: string }} options
 */
export function adminDashboard({
    companiesUrl = '/admin/companies',
    jobPostingsUrl = '/admin/job-postings',
} = {}) {
    return {
        state: 'loading', // 'loading' | 'ready' | 'error'
        errorMessage: '',
        overview: null,

        // Modal ยืนยันคำนวณสถิติใหม่ทั้งหมด
        recalculating: false,

        // Utility สำหรับ Blade
        formatThaiDate,

        init() {
            this.load();
        },

        // ---------------- ข้อมูลภาพรวม ----------------

        get unmappedSkills() {
            return this.overview?.recent_unmapped_skills ?? [];
        },

        get unmappedJobRoles() {
            return this.overview?.recent_unmapped_job_roles ?? [];
        },

        get recentCompanies() {
            return this.overview?.recent_companies ?? [];
        },

        get recentJobPostings() {
            return this.overview?.recent_job_postings ?? [];
        },

        /** จำนวนในคิวรอจัดกลุ่ม (key = key ใน data.queues) */
        queueCount(key) {
            return this.overview?.queues?.[key] ?? 0;
        },

        /** ยอดรวมของระบบ (key = key ใน data.totals) */
        totalCount(key) {
            return this.overview?.totals?.[key] ?? 0;
        },

        formatCount(value) {
            return numberFormatter.format(value ?? 0);
        },

        async load() {
            this.state = 'loading';
            this.errorMessage = '';

            try {
                const response = await getAdminOverview();
                this.overview = response.data;
                this.state = 'ready';
            } catch (error) {
                this.errorMessage = error?.message ?? 'ไม่สามารถโหลดข้อมูลภาพรวมระบบได้';
                this.state = 'error';
            }
        },

        // ---------------- ตัวช่วยแสดงผล ----------------

        companyStatusLabel(status) {
            return COMPANY_STATUS_LABELS[status?.value] ?? status?.label ?? '—';
        },

        companyStatusVariant(status) {
            return COMPANY_STATUS_VARIANTS[status?.value] ?? 'neutral';
        },

        postingStatusLabel(status) {
            return POSTING_STATUS_LABELS[status?.value] ?? status?.label ?? '—';
        },

        postingStatusVariant(status) {
            return POSTING_STATUS_VARIANTS[status?.value] ?? 'neutral';
        },

        /** ลิงก์ไปหน้ารายการบริษัทโดยค้นหาชื่อนี้ไว้ให้ */
        companyUrl(company) {
            return `${companiesUrl}?q=${encodeURIComponent(company.name)}`;
        },

        /** ลิงก์ไปหน้ารายการประกาศงานโดยค้นหาชื่อประกาศนี้ไว้ให้ */
        jobPostingUrl(posting) {
            return `${jobPostingsUrl}?q=${encodeURIComponent(posting.title)}`;
        },

        // ---------------- Modal คำนวณสถิติใหม่ทั้งหมด ----------------

        openRecalculate() {
            this.$refs.recalculateDialog?.showModal();
        },

        closeRecalculate() {
            if (this.recalculating) {
                return;
            }

            this.$refs.recalculateDialog?.close();
        },

        async confirmRecalculate() {
            if (this.recalculating) {
                return;
            }

            this.recalculating = true;
            let toast;

            try {
                const response = await recalculateAdminStats({ job_role_id: null });
                toast = {
                    message: response.message ?? 'คำนวณสถิติความต้องการทักษะใหม่ทั้งหมดเรียบร้อยแล้ว',
                    variant: 'success',
                };
            } catch (error) {
                toast = {
                    message: error?.message ?? 'ไม่สามารถคำนวณสถิติใหม่ได้ กรุณาลองใหม่อีกครั้ง',
                    variant: 'danger',
                };
            }

            this.recalculating = false;
            this.closeRecalculate();
            this.$store.toast.show(toast);
        },
    };
}
