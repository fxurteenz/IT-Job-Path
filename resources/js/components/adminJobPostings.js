import { ApiError } from '../api/client.js';
import {
    getAdminJobPosting,
    listAdminJobPostings,
    rejectAdminJobPosting,
} from '../api/endpoints/admin.js';
import { firstErrors } from '../utils/form.js';
import { formatSalary, formatThaiDate } from '../utils/jobPosting.js';
import { LEVEL_LEGEND } from '../utils/skillDemand.js';

const SEARCH_DEBOUNCE_MS = 300;
const STATUS_VALUES = ['approved', 'closed', 'rejected'];
const MAPPING_VALUES = ['counted', 'pending_mapping'];
const REJECTABLE_STATUSES = ['approved', 'closed'];
const MAX_REASON_LENGTH = 1000;
const REASON_FIELD_ID = 'reject-posting-reason';

/** แท็บสถานะ 4 แท็บ (countKey = key ใน meta.status_counts) */
const STATUS_TABS = [
    { value: '', label: 'ทั้งหมด', countKey: 'all' },
    { value: 'approved', label: 'เผยแพร่แล้ว', countKey: 'approved' },
    { value: 'closed', label: 'ปิดรับสมัคร', countKey: 'closed' },
    { value: 'rejected', label: 'ถูกถอดถอน', countKey: 'rejected' },
];

/** ตัวกรองสถานะการนับเข้าสถิติ (ส่งเป็น ?mapping=) */
const MAPPING_OPTIONS = [
    { value: '', label: 'ทุกสถานะสถิติ' },
    { value: 'counted', label: 'นับเข้าสถิติแล้ว' },
    { value: 'pending_mapping', label: 'รอจัดกลุ่มคำใหม่' },
];

/*
 * ป้ายสถานะฝั่ง FE: API ส่ง label ของ rejected เป็น "ไม่อนุมัติ" (ใช้ร่วมกับฝั่งผู้ประกอบการ)
 * แต่ในหน้า Admin แบบ Post-Moderation ต้องสื่อว่า "ถูกถอดถอน"
 */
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

const COMPANY_STATUS_LABELS = {
    approved: 'ใช้งานปกติ',
    rejected: 'ถูกระงับ',
};

/**
 * หน้าตรวจและถอดถอนประกาศงานย้อนหลัง — /admin/job-postings (Post-Moderation)
 * สัญญา API: docs/api/admin.md หมวดที่ 3
 * รองรับ ?company_id= ที่ส่งมาจากหน้า /admin/companies
 *
 * @param {{ companiesUrl?: string }} options
 */
export function adminJobPostings({ companiesUrl = '/admin/companies' } = {}) {
    return {
        // สถานะหน้าจอหลัก: 'loading' | 'ready' | 'error'
        state: 'loading',
        refreshing: false,
        errorMessage: '',
        postings: [],
        meta: null,
        tabs: STATUS_TABS,
        mappingOptions: MAPPING_OPTIONS,
        filters: { status: '', mapping: '', q: '', page: 1, company_id: null },
        companyFilterName: '',
        searchInput: '',
        searchTimer: null,
        requestSeq: 0,

        // Modal รายละเอียดประกาศงาน
        detailState: 'idle', // 'idle' | 'loading' | 'ready' | 'error'
        detailErrorMessage: '',
        detailTargetId: null,
        selectedPosting: null,
        detailRequestSeq: 0,

        // Modal ถอดถอนประกาศงาน
        rejectTarget: null,
        rejectForm: { rejection_reason: '' },
        rejectErrors: { rejection_reason: '' },
        rejecting: false,
        maxReasonLength: MAX_REASON_LENGTH,

        // Utility สำหรับ Blade
        formatThaiDate,
        formatSalary,
        levelLegend: LEVEL_LEGEND,
        companiesUrl,

        init() {
            this.readFiltersFromUrl();
            this.searchInput = this.filters.q;
            this.load();
        },

        destroy() {
            clearTimeout(this.searchTimer);
        },

        // ---------------- ตัวช่วยแสดงผล ----------------

        statusLabel(status) {
            const value = status?.value ?? status;

            return POSTING_STATUS_LABELS[value] ?? status?.label ?? '—';
        },

        statusBadgeVariant(status) {
            const value = status?.value ?? status;

            return POSTING_STATUS_VARIANTS[value] ?? 'neutral';
        },

        companyStatusLabel(status) {
            const value = status?.value ?? status;

            return COMPANY_STATUS_LABELS[value] ?? status?.label ?? '—';
        },

        isCompanySuspended(company) {
            return (company?.status?.value ?? company?.status) === 'rejected';
        },

        canReject(posting) {
            return REJECTABLE_STATUSES.includes(posting?.status?.value);
        },

        /** ประกาศที่ยังเผยแพร่อยู่แต่เลยวันหมดอายุแล้ว */
        isExpiredPublished(posting) {
            return posting?.status?.value === 'approved' && posting?.is_expired === true;
        },

        /**
         * จำนวนคำใหม่รอจัดกลุ่ม (ตำแหน่งงาน + ทักษะ)
         * รายการ (3.1) ส่ง unmapped_skills_count มา ส่วนรายละเอียด (3.2) ต้องนับจาก skills[].is_mapped เอง
         */
        unmappedTermsCount(posting) {
            const roleUnmapped = posting?.job_role?.is_mapped === false ? 1 : 0;
            const skillsUnmapped =
                posting?.unmapped_skills_count ??
                (posting?.skills ?? []).filter((skill) => skill.is_mapped === false).length;

            return roleUnmapped + skillsUnmapped;
        },

        statsLabel(posting) {
            if (posting?.is_counted_in_stats) {
                return 'นับเข้าสถิติแล้ว';
            }

            if (posting?.status?.value === 'rejected') {
                return 'ตัดออกจากสถิติ';
            }

            return this.unmappedTermsCount(posting) > 0 ? 'รอจัดกลุ่มคำใหม่' : 'ยังไม่นับเข้าสถิติ';
        },

        statsBadgeVariant(posting) {
            if (posting?.is_counted_in_stats) {
                return 'success';
            }

            return this.unmappedTermsCount(posting) > 0 && posting?.status?.value !== 'rejected'
                ? 'warning'
                : 'neutral';
        },

        /** ชื่อกลุ่มที่ใช้นับสถิติ — แสดงเมื่อคำที่ผู้ประกอบการพิมพ์ต่างจากชื่อรายการกลาง */
        canonicalHint(term) {
            if (
                !term?.is_mapped ||
                !term.canonical_name ||
                term.canonical_name === term.display_name
            ) {
                return '';
            }

            return `จัดอยู่ในกลุ่ม ${term.canonical_name}`;
        },

        levelColorClass(level) {
            const value = level?.value ?? level;

            return LEVEL_LEGEND.find((item) => item.value === value)?.colorClass ?? 'bg-muted';
        },

        levelShortLabel(level) {
            const value = level?.value ?? level;

            return value ? `ระดับ ${value}` : '—';
        },

        get unmappedSkills() {
            return (this.selectedPosting?.skills ?? []).filter((skill) => !skill.is_mapped);
        },

        get selectedHasUnmapped() {
            return (
                this.selectedPosting?.job_role?.is_mapped === false ||
                this.unmappedSkills.length > 0
            );
        },

        // ---------------- ตัวกรอง + URL (?status=&mapping=&q=&page=&company_id=) ----------------

        get statusCounts() {
            return this.meta?.status_counts ?? {};
        },

        get hasFilters() {
            return (
                this.filters.status !== '' ||
                this.filters.mapping !== '' ||
                this.filters.q !== '' ||
                this.filters.company_id !== null
            );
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
            const mapping = params.get('mapping') ?? '';
            const page = Number.parseInt(params.get('page') ?? '1', 10);
            const companyId = Number.parseInt(params.get('company_id') ?? '', 10);

            this.filters = {
                status: STATUS_VALUES.includes(status) ? status : '',
                mapping: MAPPING_VALUES.includes(mapping) ? mapping : '',
                q: (params.get('q') ?? '').trim(),
                page: Number.isInteger(page) && page > 0 ? page : 1,
                company_id: Number.isInteger(companyId) && companyId > 0 ? companyId : null,
            };
        },

        syncUrl() {
            const url = new URL(window.location.href);
            const values = {
                status: this.filters.status,
                mapping: this.filters.mapping,
                q: this.filters.q,
                company_id: this.filters.company_id ? String(this.filters.company_id) : '',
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

        selectMapping(mapping) {
            if (this.filters.mapping === mapping) {
                return;
            }

            this.filters.mapping = mapping;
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

        clearCompanyFilter() {
            this.filters.company_id = null;
            this.companyFilterName = '';
            this.filters.page = 1;
            this.load();
        },

        clearFilters() {
            clearTimeout(this.searchTimer);
            this.searchInput = '';
            this.companyFilterName = '';
            this.filters = { status: '', mapping: '', q: '', page: 1, company_id: null };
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

        // ---------------- โหลดรายการประกาศงาน ----------------

        async load() {
            const seq = ++this.requestSeq;
            this.syncUrl();

            if (this.state === 'ready') {
                this.refreshing = true;
            } else {
                this.state = 'loading';
            }

            try {
                const response = await listAdminJobPostings({
                    status: this.filters.status || undefined,
                    mapping: this.filters.mapping || undefined,
                    q: this.filters.q || undefined,
                    company_id: this.filters.company_id ?? undefined,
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

                this.postings = response.data;
                this.meta = response.meta;
                this.rememberCompanyName(response.data);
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

                this.errorMessage = error?.message ?? 'ไม่สามารถโหลดรายการประกาศงานได้';
                this.state = 'error';
            } finally {
                if (seq === this.requestSeq) {
                    this.refreshing = false;
                }
            }
        },

        /** จำชื่อบริษัทที่กำลังกรองอยู่ (API ไม่มีชื่อแยก จึงอ่านจากรายการที่โหลดมา) */
        rememberCompanyName(postings) {
            if (!this.filters.company_id) {
                this.companyFilterName = '';
                return;
            }

            const match = postings.find(
                (posting) => posting.company?.id === this.filters.company_id
            );
            if (match) {
                this.companyFilterName = match.company.name;
            }
        },

        // ---------------- Modal ดูรายละเอียดประกาศงาน ----------------

        async openDetail(posting) {
            this.detailTargetId = posting.id;
            this.selectedPosting = null;
            this.detailErrorMessage = '';
            this.detailState = 'loading';
            this.$refs.detailDialog?.showModal();

            await this.fetchDetail(posting.id);
        },

        async fetchDetail(postingId) {
            const seq = ++this.detailRequestSeq;
            this.detailState = 'loading';
            this.detailErrorMessage = '';

            try {
                const response = await getAdminJobPosting(postingId);
                if (seq !== this.detailRequestSeq) {
                    return;
                }

                this.selectedPosting = response.data;
                this.detailState = 'ready';
            } catch (error) {
                if (seq !== this.detailRequestSeq) {
                    return;
                }

                this.detailErrorMessage = error?.message ?? 'ไม่สามารถโหลดรายละเอียดประกาศงานได้';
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

        openRejectFromDetail() {
            if (!this.selectedPosting) {
                return;
            }

            const posting = this.selectedPosting;
            this.closeDetail();
            this.openReject(posting);
        },

        // ---------------- Modal ยืนยันถอดถอนประกาศงาน ----------------

        openReject(posting) {
            if (!this.canReject(posting)) {
                return;
            }

            this.rejectTarget = posting;
            this.rejectForm = { rejection_reason: '' };
            this.rejectErrors = { rejection_reason: '' };
            this.$refs.rejectDialog?.showModal();
            this.$nextTick(() => document.getElementById(REASON_FIELD_ID)?.focus());
        },

        closeReject() {
            if (this.rejecting) {
                return;
            }

            this.$refs.rejectDialog?.close();
        },

        focusReason() {
            document.getElementById(REASON_FIELD_ID)?.focus();
        },

        async confirmReject() {
            if (!this.rejectTarget || this.rejecting) {
                return;
            }

            const reason = this.rejectForm.rejection_reason.trim();
            if (!reason) {
                this.rejectErrors.rejection_reason = 'กรุณาระบุเหตุผลในการถอดถอนประกาศงาน';
                this.focusReason();
                return;
            }

            if (reason.length > MAX_REASON_LENGTH) {
                this.rejectErrors.rejection_reason = 'เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร';
                this.focusReason();
                return;
            }

            this.rejectErrors.rejection_reason = '';
            this.rejecting = true;

            try {
                const response = await rejectAdminJobPosting(this.rejectTarget.id, {
                    rejection_reason: reason,
                });

                this.$store.toast.show({
                    message: response.message ?? 'ถอดถอนประกาศงานและตัดออกจากสถิติเรียบร้อยแล้ว',
                    variant: 'success',
                });
                this.rejecting = false;
                this.closeReject();
                await this.load();
            } catch (error) {
                this.rejecting = false;

                if (error instanceof ApiError && error.status === 422) {
                    const mapped = firstErrors(error.errors);
                    this.rejectErrors.rejection_reason =
                        mapped.rejection_reason ??
                        error.message ??
                        'กรุณาระบุเหตุผลในการถอดถอนประกาศงาน';
                    this.focusReason();
                    return;
                }

                this.closeReject();
                this.$store.toast.show({
                    message: error?.message ?? 'ไม่สามารถถอดถอนประกาศงานได้ กรุณาลองใหม่อีกครั้ง',
                    variant: 'danger',
                });

                if ([404, 409].includes(error?.status)) {
                    await this.load();
                }
            }
        },
    };
}
