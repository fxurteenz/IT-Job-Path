import { listEmployerJobPostings } from '../api/endpoints/employerJobPostings.js';
import { formatThaiDate, statusBadgeVariant } from '../utils/jobPosting.js';

const LATEST_LIMIT = 5;

/**
 * หน้าภาพรวมผู้ประกอบการ — /employer/dashboard
 * การ์ดจำนวนประกาศจาก meta.status_counts + ประกาศที่แก้ไขล่าสุด 5 รายการ (ใช้ API รายการประกาศตัวเดียวกัน)
 */
export function employerDashboard() {
    return {
        state: 'loading', // 'loading' | 'ready' | 'error'
        errorMessage: '',
        latest: [],
        statusCounts: {},

        // ใช้ใน template
        formatThaiDate,
        statusBadgeVariant,

        init() {
            this.load();
        },

        /** ซ่อนปุ่มสร้างประกาศจนกว่าจะรู้สถานะบริษัท และซ่อนถาวรเมื่อบริษัทไม่ผ่านการอนุมัติ */
        get canCreate() {
            const status = this.$store.auth.user?.company?.status?.value ?? null;

            return status !== null && status !== 'rejected';
        },

        get hasAnyPostings() {
            return (this.statusCounts.all ?? 0) > 0;
        },

        countFor(key) {
            return this.statusCounts[key] ?? 0;
        },

        async load() {
            this.state = 'loading';

            try {
                const response = await listEmployerJobPostings({ per_page: LATEST_LIMIT });
                this.latest = response.data;
                this.statusCounts = response.meta?.status_counts ?? {};
                this.state = 'ready';
            } catch (error) {
                this.errorMessage = error?.message ?? 'ไม่สามารถโหลดข้อมูลภาพรวมได้';
                this.state = 'error';
            }
        },
    };
}
