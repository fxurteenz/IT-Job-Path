import { ApiError } from '../api/client.js';
import {
    getAdminCompany,
    listAdminCompanies,
    restoreAdminCompany,
    suspendAdminCompany,
} from '../api/endpoints/admin.js';
import { firstErrors, isHttpUrl } from '../utils/form.js';
import { formatThaiDate } from '../utils/jobPosting.js';

const SEARCH_DEBOUNCE_MS = 300;
const STATUS_VALUES = ['approved', 'rejected'];
const MAX_REASON_LENGTH = 1000;

/** แท็บสถานะ 3 แท็บ: ทั้งหมด + ใช้งานปกติ + ถูกระงับ (countKey = key ใน meta.status_counts) */
const STATUS_TABS = [
    { value: '', label: 'ทั้งหมด', countKey: 'all' },
    { value: 'approved', label: 'ใช้งานปกติ', countKey: 'approved' },
    { value: 'rejected', label: 'ถูกระงับ', countKey: 'rejected' },
];

const COMPANY_STATUS_LABELS = {
    approved: 'ใช้งานปกติ',
    rejected: 'ถูกระงับ',
};

const COMPANY_STATUS_VARIANTS = {
    approved: 'success',
    rejected: 'danger',
};

/**
 * หน้าจัดการและระงับ/ปลดระงับบริษัทผู้ประกอบการ — /admin/companies (Post-Moderation)
 * สัญญา API: docs/api/admin.md หมวดที่ 2
 *
 * @param {{ jobPostingsUrl?: string }} options
 */
export function adminCompanies({ jobPostingsUrl = '/admin/job-postings' } = {}) {
    return {
        // สถานะหน้าจอหลัก: 'loading' | 'ready' | 'error'
        state: 'loading',
        refreshing: false,
        errorMessage: '',
        companies: [],
        meta: null,
        tabs: STATUS_TABS,
        filters: { status: '', q: '', page: 1 },
        searchInput: '',
        searchTimer: null,
        requestSeq: 0,

        // Modal รายละเอียดบริษัท
        detailState: 'idle', // 'idle' | 'loading' | 'ready' | 'error'
        detailErrorMessage: '',
        detailTargetId: null,
        selectedCompany: null,
        detailRequestSeq: 0,

        // Modal ระงับบริษัท
        suspendTarget: null,
        suspendForm: { rejection_reason: '' },
        suspendErrors: { rejection_reason: '' },
        suspending: false,
        maxReasonLength: MAX_REASON_LENGTH,

        // Modal ปลดระงับบริษัท
        restoreTarget: null,
        restoring: false,

        // Utility สำหรับ Blade
        formatThaiDate,
        isHttpUrl,

        init() {
            this.readFiltersFromUrl();
            this.searchInput = this.filters.q;
            this.load();
        },

        // ---------------- ตัวช่วยแสดงผล ----------------

        statusLabel(status) {
            const value = status?.value ?? status;

            return COMPANY_STATUS_LABELS[value] ?? status?.label ?? '—';
        },

        statusBadgeVariant(status) {
            const value = status?.value ?? status;

            return COMPANY_STATUS_VARIANTS[value] ?? 'neutral';
        },

        safeWebsiteUrl(url) {
            const trimmed = String(url ?? '').trim();

            return trimmed && isHttpUrl(trimmed) ? trimmed : null;
        },

        companyPostingsUrl(companyId) {
            return `${jobPostingsUrl}?company_id=${encodeURIComponent(companyId)}`;
        },

        /** จำนวนประกาศที่เปิดเผยแพร่อยู่ (รองรับทั้งข้อมูลจากตารางและ Modal รายละเอียด) */
        publishedCountFor(company) {
            return (
                company?.published_postings_count ??
                company?.postings_summary?.published_postings_count ??
                0
            );
        },

        /** จำนวนประกาศรวมที่ไม่นับฉบับร่าง */
        totalPostingsCountFor(company) {
            if (typeof company?.total_postings_count === 'number') {
                return company.total_postings_count;
            }

            const summary = company?.postings_summary;
            if (!summary) {
                return 0;
            }

            return (
                (summary.published_postings_count ?? 0) +
                (summary.closed_postings_count ?? 0) +
                (summary.rejected_postings_count ?? 0)
            );
        },

        // ---------------- ตัวกรอง + URL (?status=&q=&page=) ----------------

        get statusCounts() {
            return this.meta?.status_counts ?? {};
        },

        get hasFilters() {
            return this.filters.status !== '' || this.filters.q !== '';
        },

        get lastPage() {
            return this.meta?.last_page ?? 1;
        },

        /** เลขหน้าที่แสดงในตัวแบ่งหน้า (สูงสุด 5 หน้ารอบหน้าปัจจุบัน) */
        get pageNumbers() {
            const current = this.filters.page;
            const start = Math.max(1, Math.min(current - 2, this.lastPage - 4));
            const end = Math.min(this.lastPage, start + 4);

            return Array.from({ length: end - start + 1 }, (_, index) => start + index);
        },

        countFor(tab) {
            return this.meta ? (this.statusCounts[tab.countKey] ?? 0) : '…';
        },

        readFiltersFromUrl() {
            const params = new URLSearchParams(window.location.search);
            const status = params.get('status') ?? '';
            const page = Number.parseInt(params.get('page') ?? '1', 10);

            this.filters = {
                status: STATUS_VALUES.includes(status) ? status : '',
                q: (params.get('q') ?? '').trim(),
                page: Number.isInteger(page) && page > 0 ? page : 1,
            };
        },

        syncUrl() {
            const url = new URL(window.location.href);
            const values = {
                status: this.filters.status,
                q: this.filters.q,
                page: this.filters.page > 1 ? String(this.filters.page) : '',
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

        selectStatus(status) {
            if (this.filters.status === status) {
                return;
            }

            this.filters.status = status;
            this.filters.page = 1;
            this.load();
        },

        onSearchInput() {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.applySearch(), SEARCH_DEBOUNCE_MS);
        },

        applySearch() {
            clearTimeout(this.searchTimer);
            const q = this.searchInput.trim();
            if (q === this.filters.q) {
                return;
            }

            this.filters.q = q;
            this.filters.page = 1;
            this.load();
        },

        clearFilters() {
            clearTimeout(this.searchTimer);
            this.searchInput = '';
            this.filters = { status: '', q: '', page: 1 };
            this.load();
        },

        goToPage(page) {
            if (page < 1 || page > this.lastPage || page === this.filters.page) {
                return;
            }

            this.filters.page = page;
            this.load();
            this.$nextTick(() => this.$refs.listTop?.scrollIntoView({ behavior: 'smooth' }));
        },

        // ---------------- โหลดรายการบริษัท ----------------

        async load() {
            const seq = ++this.requestSeq;
            this.syncUrl();

            if (this.state === 'ready') {
                this.refreshing = true;
            } else {
                this.state = 'loading';
            }

            try {
                const response = await listAdminCompanies({
                    status: this.filters.status || undefined,
                    q: this.filters.q || undefined,
                    page: this.filters.page,
                });

                if (seq !== this.requestSeq) {
                    return;
                }

                const lastPage = response.meta?.last_page ?? 1;
                if (response.data.length === 0 && this.filters.page > lastPage) {
                    this.filters.page = lastPage;
                    await this.load();
                    return;
                }

                this.companies = response.data;
                this.meta = response.meta;
                this.state = 'ready';

                const currentPage = response.meta?.current_page;
                if (currentPage && currentPage !== this.filters.page) {
                    this.filters.page = currentPage;
                    this.syncUrl();
                }
            } catch (error) {
                if (seq !== this.requestSeq) {
                    return;
                }

                this.errorMessage = error?.message ?? 'ไม่สามารถโหลดรายการบริษัทได้';
                this.state = 'error';
            } finally {
                if (seq === this.requestSeq) {
                    this.refreshing = false;
                }
            }
        },

        // ---------------- Modal ดูรายละเอียดบริษัท ----------------

        async openDetail(company) {
            this.detailTargetId = company.id;
            this.selectedCompany = null;
            this.detailErrorMessage = '';
            this.detailState = 'loading';
            this.$refs.detailDialog?.showModal();

            await this.fetchDetail(company.id);
        },

        async fetchDetail(companyId) {
            const seq = ++this.detailRequestSeq;
            this.detailState = 'loading';
            this.detailErrorMessage = '';

            try {
                const response = await getAdminCompany(companyId);
                if (seq !== this.detailRequestSeq) {
                    return;
                }

                this.selectedCompany = response.data;
                this.detailState = 'ready';
            } catch (error) {
                if (seq !== this.detailRequestSeq) {
                    return;
                }

                this.detailErrorMessage = error?.message ?? 'ไม่สามารถโหลดรายละเอียดบริษัทได้';
                this.detailState = 'error';
            }
        },

        retryDetail() {
            if (this.detailTargetId !== null) {
                this.fetchDetail(this.detailTargetId);
            }
        },

        closeDetail() {
            this.$refs.detailDialog?.close();
        },

        openSuspendFromDetail() {
            if (!this.selectedCompany) {
                return;
            }

            const company = this.selectedCompany;
            this.closeDetail();
            this.openSuspend(company);
        },

        openRestoreFromDetail() {
            if (!this.selectedCompany) {
                return;
            }

            const company = this.selectedCompany;
            this.closeDetail();
            this.openRestore(company);
        },

        // ---------------- Modal ยืนยันระงับบริษัท ----------------

        openSuspend(company) {
            this.suspendTarget = company;
            this.suspendForm = { rejection_reason: '' };
            this.suspendErrors = { rejection_reason: '' };
            this.$refs.suspendDialog?.showModal();
            this.$nextTick(() => document.getElementById('suspend-rejection-reason')?.focus());
        },

        closeSuspend() {
            if (this.suspending) {
                return;
            }

            this.$refs.suspendDialog?.close();
        },

        async confirmSuspend() {
            if (!this.suspendTarget || this.suspending) {
                return;
            }

            const reason = this.suspendForm.rejection_reason.trim();
            if (!reason) {
                this.suspendErrors.rejection_reason = 'กรุณาระบุเหตุผลในการระงับบริษัท';
                document.getElementById('suspend-rejection-reason')?.focus();
                return;
            }

            if (reason.length > MAX_REASON_LENGTH) {
                this.suspendErrors.rejection_reason = 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร';
                document.getElementById('suspend-rejection-reason')?.focus();
                return;
            }

            this.suspendErrors.rejection_reason = '';
            this.suspending = true;

            try {
                const response = await suspendAdminCompany(this.suspendTarget.id, {
                    rejection_reason: reason,
                });

                this.$store.toast.show({
                    message: response.message ?? 'ระงับการใช้งานบริษัทเรียบร้อยแล้ว',
                    variant: 'success',
                });
                this.suspending = false;
                this.closeSuspend();
                await this.load();
            } catch (error) {
                this.suspending = false;

                if (error instanceof ApiError && error.status === 422) {
                    const mapped = firstErrors(error.errors);
                    this.suspendErrors.rejection_reason =
                        mapped.rejection_reason ?? error.message ?? 'กรุณาระบุเหตุผลในการระงับบริษัท';
                    document.getElementById('suspend-rejection-reason')?.focus();
                    return;
                }

                this.closeSuspend();
                this.$store.toast.show({
                    message: error?.message ?? 'ไม่สามารถระงับการใช้งานบริษัทได้ กรุณาลองใหม่อีกครั้ง',
                    variant: 'danger',
                });

                if ([404, 409].includes(error?.status)) {
                    await this.load();
                }
            }
        },

        // ---------------- Modal ยืนยันปลดระงับบริษัท ----------------

        openRestore(company) {
            this.restoreTarget = company;
            this.$refs.restoreDialog?.showModal();
        },

        closeRestore() {
            if (this.restoring) {
                return;
            }

            this.$refs.restoreDialog?.close();
        },

        async confirmRestore() {
            if (!this.restoreTarget || this.restoring) {
                return;
            }

            this.restoring = true;

            try {
                const response = await restoreAdminCompany(this.restoreTarget.id);
                this.$store.toast.show({
                    message: response.message ?? 'ปลดระงับการใช้งานบริษัทเรียบร้อยแล้ว',
                    variant: 'success',
                });
                this.restoring = false;
                this.closeRestore();
                await this.load();
            } catch (error) {
                this.restoring = false;
                this.closeRestore();
                this.$store.toast.show({
                    message: error?.message ?? 'ไม่สามารถปลดระงับการใช้งานบริษัทได้ กรุณาลองใหม่อีกครั้ง',
                    variant: 'danger',
                });

                if ([404, 409].includes(error?.status)) {
                    await this.load();
                }
            }
        },
    };
}
