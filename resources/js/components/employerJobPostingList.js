import { ApiError } from '../api/client.js';
import {
    closeEmployerJobPosting,
    deleteEmployerJobPosting,
    listEmployerJobPostings,
    submitEmployerJobPosting,
    withdrawEmployerJobPosting,
} from '../api/endpoints/employerJobPostings.js';
import {
    JOB_POSTING_STATUS_OPTIONS,
    formatSalary,
    formatThaiDate,
    statusBadgeVariant,
} from '../utils/jobPosting.js';

const SEARCH_DEBOUNCE_MS = 300;
const STATUS_VALUES = JOB_POSTING_STATUS_OPTIONS.map((option) => option.value);

/** แท็บ 6 อัน: ทั้งหมด + 5 สถานะ (value '' = ไม่กรอง, countKey = key ใน meta.status_counts) */
const STATUS_TABS = [
    { value: '', label: 'ทั้งหมด', countKey: 'all' },
    ...JOB_POSTING_STATUS_OPTIONS.map(({ value, label }) => ({ value, label, countKey: value })),
];

/** การกระทำที่ต้องยืนยันผ่าน <x-ui.modal> ก่อนเรียก API (x-ref ของ dialog = `${action}Dialog`) */
const CONFIRM_ACTIONS = {
    withdraw: withdrawEmployerJobPosting,
    close: closeEmployerJobPosting,
    delete: deleteEmployerJobPosting,
};

/**
 * หน้ารายการประกาศงานของฉัน — /employer/job-postings (docs/fe/employer-job-postings.md ข้อ 5.2)
 *
 * @param {{ createUrl: string, editUrlTemplate: string }} urls editUrlTemplate มี "__ID__" แทนเลขประกาศ
 */
export function employerJobPostingList({ createUrl, editUrlTemplate }) {
    return {
        state: 'loading', // 'loading' | 'ready' | 'error'
        refreshing: false,
        errorMessage: '',
        postings: [],
        meta: null,
        tabs: STATUS_TABS,
        filters: { status: '', q: '', page: 1 },
        searchInput: '',
        searchTimer: null,
        requestSeq: 0,

        submittingId: null,
        confirming: { action: null, posting: null },
        processing: false,

        // ใช้ใน template
        formatSalary,
        formatThaiDate,
        statusBadgeVariant,

        init() {
            this.readFiltersFromUrl();
            this.searchInput = this.filters.q;
            this.load();
        },

        // ---------------- สถานะบริษัท (จาก $store.auth) และสิทธิ์ของปุ่ม ----------------

        /** null = ยังโหลดไม่เสร็จหรือโหลดไม่ได้ → ซ่อนปุ่มดำเนินการทั้งหมดไว้ก่อน */
        get companyStatus() {
            return this.$store.auth.user?.company?.status?.value ?? null;
        },

        get canCreate() {
            return this.companyStatus !== null && this.companyStatus !== 'rejected';
        },

        /**
         * ปุ่มที่แสดงบนการ์ดตามสถานะประกาศ × สถานะบริษัท (ตารางในเอกสาร FE ข้อ 5.2)
         */
        actionsFor(posting) {
            const company = this.companyStatus;
            const status = posting.status.value;

            if (company === null) {
                return {};
            }

            // บริษัทไม่ผ่านการอนุมัติ: เหลือเฉพาะปุ่มลบ
            if (company === 'rejected') {
                return { delete: true };
            }

            return {
                edit: status !== 'closed',
                submit: status === 'draft' || status === 'rejected',
                submitDisabled: company !== 'approved',
                withdraw: status === 'pending',
                close: status === 'approved' && company === 'approved',
                copy: true,
                delete: true,
            };
        },

        editUrl(id) {
            return editUrlTemplate.replace('__ID__', encodeURIComponent(id));
        },

        copyUrl(id) {
            return `${createUrl}?from=${encodeURIComponent(id)}`;
        },

        // ---------------- ตัวกรอง + URL (?status=&q=&page=) ----------------

        get statusCounts() {
            return this.meta?.status_counts ?? {};
        },

        get hasFilters() {
            return this.filters.status !== '' || this.filters.q !== '';
        },

        get hasAnyPostings() {
            return (this.statusCounts.all ?? 0) > 0;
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

        // ---------------- โหลดข้อมูล ----------------

        async load() {
            const seq = ++this.requestSeq;
            this.syncUrl();

            // โหลดครั้งแรก/หลัง error → Skeleton; ถ้ามีรายการแสดงอยู่แล้ว → คงรายการไว้และหรี่ลงระหว่างโหลด
            if (this.state === 'ready') {
                this.refreshing = true;
            } else {
                this.state = 'loading';
            }

            try {
                const response = await listEmployerJobPostings({
                    status: this.filters.status || undefined,
                    q: this.filters.q || undefined,
                    page: this.filters.page,
                });

                // ผลลัพธ์ของคำขอเก่า (เช่น พิมพ์ค้นหาเร็ว ๆ) มาถึงทีหลัง → ทิ้ง
                if (seq !== this.requestSeq) {
                    return;
                }

                // หน้าปัจจุบันว่างเพราะเพิ่งลบรายการสุดท้ายของหน้า → ถอยไปหน้าสุดท้ายที่มีข้อมูล
                const lastPage = response.meta?.last_page ?? 1;
                if (response.data.length === 0 && this.filters.page > lastPage) {
                    this.filters.page = lastPage;
                    await this.load();
                    return;
                }

                this.postings = response.data;
                this.meta = response.meta;
                this.state = 'ready';

                // ยึดเลขหน้าจาก API (กรณีเซิร์ฟเวอร์ปรับเลขหน้าให้อยู่ในช่วงที่ถูกต้อง)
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

        // ---------------- ปุ่มลัด: ส่งขออนุมัติ (ไม่ต้องยืนยัน) ----------------

        async submitPosting(posting) {
            if (this.submittingId !== null) {
                return;
            }

            this.submittingId = posting.id;
            try {
                const response = await submitEmployerJobPosting(posting.id);
                this.$store.toast.show({ message: response.message, variant: 'success' });
                await this.load();
            } catch (error) {
                if (error instanceof ApiError && error.status === 422) {
                    // ฉบับร่างยังไม่ครบเกณฑ์ส่งอนุมัติ → แจ้งเหตุผลแรกพร้อมลิงก์ไปหน้าแก้ไข
                    const firstError = Object.values(error.errors ?? {})[0]?.[0];
                    this.$store.toast.show({
                        message: `ส่งขออนุมัติไม่สำเร็จ: ${firstError ?? error.message}`,
                        variant: 'danger',
                        action: { label: 'ไปแก้ไขประกาศ', href: this.editUrl(posting.id) },
                    });
                } else {
                    this.$store.toast.show({
                        message: error?.message ?? 'ไม่สามารถส่งขออนุมัติได้ กรุณาลองใหม่อีกครั้ง',
                        variant: 'danger',
                    });
                    // 404/409 = สถานะเปลี่ยนไปแล้ว (เช่น ถูกลบหรือ Admin ตรวจแล้ว) → โหลดรายการล่าสุด
                    if ([404, 409].includes(error?.status)) {
                        await this.load();
                    }
                }
            } finally {
                this.submittingId = null;
            }
        },

        // ---------------- ปุ่มที่ต้องยืนยันผ่าน Modal: ดึงกลับ / ปิดรับสมัคร / ลบ ----------------

        openConfirm(action, posting) {
            this.confirming = { action, posting };
            this.$refs[`${action}Dialog`]?.showModal();
        },

        closeConfirm() {
            if (this.processing) {
                return;
            }

            this.$refs[`${this.confirming.action}Dialog`]?.close();
        },

        async confirmAction() {
            const { action, posting } = this.confirming;
            const request = CONFIRM_ACTIONS[action];
            if (!request || !posting || this.processing) {
                return;
            }

            this.processing = true;
            try {
                const response = await request(posting.id);
                this.$store.toast.show({ message: response.message, variant: 'success' });
                this.processing = false;
                this.closeConfirm();
                await this.load();
            } catch (error) {
                this.processing = false;
                this.closeConfirm();
                this.$store.toast.show({
                    message: error?.message ?? 'ไม่สามารถดำเนินการได้ กรุณาลองใหม่อีกครั้ง',
                    variant: 'danger',
                });
                if ([404, 409].includes(error?.status)) {
                    await this.load();
                }
            }
        },
    };
}
