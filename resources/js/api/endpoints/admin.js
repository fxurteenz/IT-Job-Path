import { apiClient } from '../client.js';
import { mockError, mockValidationError, wait } from '../mockUtils.js';
import adminSeed from '../../mocks/admin.json';

/*
 * สัญญา API: docs/api/admin.md
 *
 * ============================== Mock mode (VITE_USE_MOCKS=true) ==============================
 * - ข้อมูลถูกเก็บใน sessionStorage (itjobpath:mock:admin:v1) คงสภาพข้ามหน้า
 *   ล้างกลับเป็นค่าเริ่มต้นได้ด้วย ?mock_reset=1 บน URL
 * - ซ่อนฉบับร่าง (draft) ของผู้ประกอบการออกจากสายตา Admin ทั้งหมด (หากระบุ ID ที่เป็น draft ตอบ 404)
 * - คำนวณ is_counted_in_stats, status_counts, group_counts และ overview แบบ Dynamic จาก State จริง
 * - จำลอง Error ตามสัญญา: 404 (ไม่พบ/เป็น draft), 409 (ผิดสถานะ/ยังมีข้อมูลผูกอยู่), 422 (Validation)
 * =============================================================================================
 */

const ADMIN_BASE = '/api/v1/admin';
const STORE_KEY = 'itjobpath:mock:admin:v1';

// ===================== 1. Dashboard & Analytics =====================

/**
 * 1.1 GET /api/v1/admin/overview — ภาพรวมระบบและรายการด่วนสำหรับผู้ดูแลระบบ
 */
export function getAdminOverview() {
    return apiClient.get(`${ADMIN_BASE}/overview`, {
        redirectOn401: true,
        mock: () => mockGetOverview(),
    });
}

/**
 * 1.2 POST /api/v1/admin/stats/recalculate — คำนวณสถิติความต้องการทักษะใหม่
 * @param {{ job_role_id?: number | null }} payload
 */
export function recalculateAdminStats(payload = { job_role_id: null }) {
    return apiClient.post(`${ADMIN_BASE}/stats/recalculate`, payload, {
        redirectOn401: true,
        mock: () => mockRecalculateStats(payload),
    });
}

// ===================== 2. Companies (Post-Moderation) =====================

/**
 * 2.1 GET /api/v1/admin/companies — รายการบริษัททั้งหมด
 * @param {{ status?: 'approved' | 'rejected', q?: string, page?: number, per_page?: number }} params
 */
export function listAdminCompanies(params = {}) {
    return apiClient.get(`${ADMIN_BASE}/companies`, {
        params,
        redirectOn401: true,
        mock: () => mockListCompanies(params),
    });
}

/**
 * 2.2 GET /api/v1/admin/companies/{company} — รายละเอียดบริษัทและจำนวนประกาศงาน
 */
export function getAdminCompany(companyId) {
    return apiClient.get(`${ADMIN_BASE}/companies/${encodeURIComponent(companyId)}`, {
        redirectOn401: true,
        mock: () => mockGetCompany(companyId),
    });
}

/**
 * 2.3 POST /api/v1/admin/companies/{company}/suspend — ระงับบริษัทและตัดประกาศออกจากหน้าเว็บ/สถิติ
 * @param {number | string} companyId
 * @param {{ rejection_reason: string }} payload
 */
export function suspendAdminCompany(companyId, payload) {
    return apiClient.post(
        `${ADMIN_BASE}/companies/${encodeURIComponent(companyId)}/suspend`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockSuspendCompany(companyId, payload),
        }
    );
}

/**
 * 2.4 POST /api/v1/admin/companies/{company}/restore — ปลดระงับบริษัทกลับมาใช้งานปกติ
 */
export function restoreAdminCompany(companyId) {
    return apiClient.post(
        `${ADMIN_BASE}/companies/${encodeURIComponent(companyId)}/restore`,
        undefined,
        {
            redirectOn401: true,
            mock: () => mockRestoreCompany(companyId),
        }
    );
}

// ===================== 3. Job Postings (Post-Moderation) =====================

/**
 * 3.1 GET /api/v1/admin/job-postings — รายการประกาศงาน (ไม่รวมฉบับร่าง draft)
 * @param {{
 *   status?: 'approved' | 'closed' | 'rejected',
 *   company_id?: number,
 *   job_role_id?: number,
 *   mapping?: 'counted' | 'pending_mapping',
 *   q?: string,
 *   page?: number,
 *   per_page?: number,
 * }} params
 */
export function listAdminJobPostings(params = {}) {
    return apiClient.get(`${ADMIN_BASE}/job-postings`, {
        params,
        redirectOn401: true,
        mock: () => mockListJobPostings(params),
    });
}

/**
 * 3.2 GET /api/v1/admin/job-postings/{jobPosting} — รายละเอียดประกาศงานครบทุกฟิลด์
 */
export function getAdminJobPosting(jobPostingId) {
    return apiClient.get(`${ADMIN_BASE}/job-postings/${encodeURIComponent(jobPostingId)}`, {
        redirectOn401: true,
        mock: () => mockGetJobPosting(jobPostingId),
    });
}

/**
 * 3.3 POST /api/v1/admin/job-postings/{jobPosting}/reject — ถอดถอนประกาศงานออกจากหน้าเว็บและสถิติ
 * @param {number | string} jobPostingId
 * @param {{ rejection_reason: string }} payload
 */
export function rejectAdminJobPosting(jobPostingId, payload) {
    return apiClient.post(
        `${ADMIN_BASE}/job-postings/${encodeURIComponent(jobPostingId)}/reject`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockRejectJobPosting(jobPostingId, payload),
        }
    );
}

// ===================== 4. Skill Categories & Skills =====================

/**
 * 4.1 GET /api/v1/admin/skill-categories — รายการหมวดหมู่ทักษะ (ไม่แบ่งหน้า)
 */
export function listAdminSkillCategories() {
    return apiClient.get(`${ADMIN_BASE}/skill-categories`, {
        redirectOn401: true,
        mock: () => mockListCategories(SKILL_DOMAIN),
    });
}

/**
 * 4.2 POST /api/v1/admin/skill-categories — สร้างหมวดหมู่ทักษะ
 * @param {{ name: string, sort_order?: number | null }} payload
 */
export function createAdminSkillCategory(payload) {
    return apiClient.post(`${ADMIN_BASE}/skill-categories`, payload, {
        redirectOn401: true,
        mock: () => mockCreateCategory(SKILL_DOMAIN, payload),
    });
}

/**
 * 4.2 PUT /api/v1/admin/skill-categories/{skillCategory} — แก้ไขหมวดหมู่ทักษะ
 * @param {number | string} categoryId
 * @param {{ name: string, sort_order?: number | null }} payload
 */
export function updateAdminSkillCategory(categoryId, payload) {
    return apiClient.put(
        `${ADMIN_BASE}/skill-categories/${encodeURIComponent(categoryId)}`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockUpdateCategory(SKILL_DOMAIN, categoryId, payload),
        }
    );
}

/**
 * 4.3 DELETE /api/v1/admin/skill-categories/{skillCategory} — ลบหมวดหมู่ทักษะ
 */
export function deleteAdminSkillCategory(categoryId) {
    return apiClient.delete(`${ADMIN_BASE}/skill-categories/${encodeURIComponent(categoryId)}`, {
        redirectOn401: true,
        mock: () => mockDeleteCategory(SKILL_DOMAIN, categoryId),
    });
}

/**
 * 4.4 GET /api/v1/admin/skills — รายการทักษะกลาง (พร้อมคำพ้อง) หรือคิวคำใหม่รอจัดกลุ่ม
 * @param {{ group?: 'canonical' | 'unmapped', category_id?: number, q?: string, page?: number, per_page?: number }} params
 */
export function listAdminSkills(params = {}) {
    return apiClient.get(`${ADMIN_BASE}/skills`, {
        params,
        redirectOn401: true,
        mock: () => mockListTerms(SKILL_DOMAIN, params),
    });
}

/**
 * 4.5 POST /api/v1/admin/skills — สร้างรายการกลางทักษะ
 * @param {{ name: string, skill_category_id: number, description?: string | null, keywords?: string[] }} payload
 */
export function createAdminSkill(payload) {
    return apiClient.post(`${ADMIN_BASE}/skills`, payload, {
        redirectOn401: true,
        mock: () => mockCreateTerm(SKILL_DOMAIN, payload),
    });
}

/**
 * 4.5 PUT /api/v1/admin/skills/{skill} — แก้ไขรายการกลางทักษะ
 * @param {number | string} skillId
 * @param {{ name: string, skill_category_id: number, description?: string | null }} payload
 */
export function updateAdminSkill(skillId, payload) {
    return apiClient.put(`${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}`, payload, {
        redirectOn401: true,
        mock: () => mockUpdateTerm(SKILL_DOMAIN, skillId, payload),
    });
}

/**
 * 4.6 DELETE /api/v1/admin/skills/{skill} — ปิดใช้งานรายการกลางทักษะ (Soft Delete)
 */
export function deleteAdminSkill(skillId) {
    return apiClient.delete(`${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}`, {
        redirectOn401: true,
        mock: () => mockDeleteTerm(SKILL_DOMAIN, skillId),
    });
}

/**
 * 4.7 POST /api/v1/admin/skills/{skill}/map — จัดกลุ่มคำใหม่ หรือยุบรวมรายการกลางเข้าด้วยกัน
 * @param {number | string} skillId
 * @param {{
 *   mode: 'promote_canonical' | 'map_keyword',
 *   name?: string,
 *   skill_category_id?: number,
 *   description?: string | null,
 *   canonical_id?: number,
 * }} payload
 */
export function mapAdminSkill(skillId, payload) {
    return apiClient.post(`${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}/map`, payload, {
        redirectOn401: true,
        mock: () => mockMapTerm(SKILL_DOMAIN, skillId, payload),
    });
}

/**
 * 4.8 POST /api/v1/admin/skills/{skill}/keywords — เพิ่มคำพ้องใหม่ให้รายการกลางทักษะ
 * @param {number | string} skillId
 * @param {{ name: string }} payload
 */
export function addAdminSkillKeyword(skillId, payload) {
    return apiClient.post(`${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}/keywords`, payload, {
        redirectOn401: true,
        mock: () => mockAddKeyword(SKILL_DOMAIN, skillId, payload),
    });
}

/**
 * 4.8 DELETE /api/v1/admin/skills/{skill}/keywords/{keyword} — ลบหรือถอดคำพ้องทักษะออกจากกลุ่ม
 */
export function removeAdminSkillKeyword(skillId, keywordId) {
    return apiClient.delete(
        `${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}/keywords/${encodeURIComponent(keywordId)}`,
        {
            redirectOn401: true,
            mock: () => mockRemoveKeyword(SKILL_DOMAIN, skillId, keywordId),
        }
    );
}

/**
 * 4.8 POST /api/v1/admin/skills/{skill}/swap-canonical — สลับให้คำพ้องขึ้นมาเป็นชื่อรายการกลางหลัก
 * @param {number | string} skillId
 * @param {{ keyword_id: number }} payload
 */
export function swapAdminSkillCanonical(skillId, payload) {
    return apiClient.post(
        `${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}/swap-canonical`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockSwapCanonical(SKILL_DOMAIN, skillId, payload),
        }
    );
}

/**
 * 4.9 POST /api/v1/admin/skills/{skill}/reject — ปฏิเสธคำทักษะขยะและถอดออกจากประกาศงานอัตโนมัติ
 */
export function rejectAdminSkill(skillId) {
    return apiClient.post(`${ADMIN_BASE}/skills/${encodeURIComponent(skillId)}/reject`, undefined, {
        redirectOn401: true,
        mock: () => mockRejectSkill(skillId),
    });
}

// ===================== 5. Job Role Categories & Job Roles =====================

/**
 * 5.1 GET /api/v1/admin/job-role-categories — รายการหมวดหมู่สายงาน (ไม่แบ่งหน้า)
 */
export function listAdminJobRoleCategories() {
    return apiClient.get(`${ADMIN_BASE}/job-role-categories`, {
        redirectOn401: true,
        mock: () => mockListCategories(JOB_ROLE_DOMAIN),
    });
}

/**
 * 5.2 POST /api/v1/admin/job-role-categories — สร้างหมวดหมู่สายงาน
 * @param {{ name: string, sort_order?: number | null }} payload
 */
export function createAdminJobRoleCategory(payload) {
    return apiClient.post(`${ADMIN_BASE}/job-role-categories`, payload, {
        redirectOn401: true,
        mock: () => mockCreateCategory(JOB_ROLE_DOMAIN, payload),
    });
}

/**
 * 5.2 PUT /api/v1/admin/job-role-categories/{jobRoleCategory} — แก้ไขหมวดหมู่สายงาน
 * @param {number | string} categoryId
 * @param {{ name: string, sort_order?: number | null }} payload
 */
export function updateAdminJobRoleCategory(categoryId, payload) {
    return apiClient.put(
        `${ADMIN_BASE}/job-role-categories/${encodeURIComponent(categoryId)}`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockUpdateCategory(JOB_ROLE_DOMAIN, categoryId, payload),
        }
    );
}

/**
 * 5.3 DELETE /api/v1/admin/job-role-categories/{jobRoleCategory} — ลบหมวดหมู่สายงาน
 */
export function deleteAdminJobRoleCategory(categoryId) {
    return apiClient.delete(`${ADMIN_BASE}/job-role-categories/${encodeURIComponent(categoryId)}`, {
        redirectOn401: true,
        mock: () => mockDeleteCategory(JOB_ROLE_DOMAIN, categoryId),
    });
}

/**
 * 5.4 GET /api/v1/admin/job-roles — รายการตำแหน่งงานกลาง (พร้อมคำพ้อง) หรือคิวคำใหม่รอจัดกลุ่ม
 * @param {{ group?: 'canonical' | 'unmapped', category_id?: number, q?: string, page?: number, per_page?: number }} params
 */
export function listAdminJobRoles(params = {}) {
    return apiClient.get(`${ADMIN_BASE}/job-roles`, {
        params,
        redirectOn401: true,
        mock: () => mockListTerms(JOB_ROLE_DOMAIN, params),
    });
}

/**
 * 5.5 POST /api/v1/admin/job-roles — สร้างรายการกลางตำแหน่งงาน
 * @param {{ name: string, job_role_category_id: number, description?: string | null, keywords?: string[] }} payload
 */
export function createAdminJobRole(payload) {
    return apiClient.post(`${ADMIN_BASE}/job-roles`, payload, {
        redirectOn401: true,
        mock: () => mockCreateTerm(JOB_ROLE_DOMAIN, payload),
    });
}

/**
 * 5.5 PUT /api/v1/admin/job-roles/{jobRole} — แก้ไขรายการกลางตำแหน่งงาน
 * @param {number | string} jobRoleId
 * @param {{ name: string, job_role_category_id: number, description?: string | null }} payload
 */
export function updateAdminJobRole(jobRoleId, payload) {
    return apiClient.put(`${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}`, payload, {
        redirectOn401: true,
        mock: () => mockUpdateTerm(JOB_ROLE_DOMAIN, jobRoleId, payload),
    });
}

/**
 * 5.6 DELETE /api/v1/admin/job-roles/{jobRole} — ปิดใช้งานรายการกลางตำแหน่งงาน (Soft Delete)
 */
export function deleteAdminJobRole(jobRoleId) {
    return apiClient.delete(`${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}`, {
        redirectOn401: true,
        mock: () => mockDeleteTerm(JOB_ROLE_DOMAIN, jobRoleId),
    });
}

/**
 * 5.7 POST /api/v1/admin/job-roles/{jobRole}/map — จัดกลุ่มคำตำแหน่งงานใหม่ หรือยุบรวมรายการกลาง
 * @param {number | string} jobRoleId
 * @param {{
 *   mode: 'promote_canonical' | 'map_keyword',
 *   name?: string,
 *   job_role_category_id?: number,
 *   description?: string | null,
 *   canonical_id?: number,
 * }} payload
 */
export function mapAdminJobRole(jobRoleId, payload) {
    return apiClient.post(`${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}/map`, payload, {
        redirectOn401: true,
        mock: () => mockMapTerm(JOB_ROLE_DOMAIN, jobRoleId, payload),
    });
}

/**
 * 5.8 POST /api/v1/admin/job-roles/{jobRole}/keywords — เพิ่มคำพ้องใหม่ให้ตำแหน่งงานกลาง
 * @param {number | string} jobRoleId
 * @param {{ name: string }} payload
 */
export function addAdminJobRoleKeyword(jobRoleId, payload) {
    return apiClient.post(
        `${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}/keywords`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockAddKeyword(JOB_ROLE_DOMAIN, jobRoleId, payload),
        }
    );
}

/**
 * 5.8 DELETE /api/v1/admin/job-roles/{jobRole}/keywords/{keyword} — ลบหรือถอดคำพ้องตำแหน่งงาน
 */
export function removeAdminJobRoleKeyword(jobRoleId, keywordId) {
    return apiClient.delete(
        `${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}/keywords/${encodeURIComponent(keywordId)}`,
        {
            redirectOn401: true,
            mock: () => mockRemoveKeyword(JOB_ROLE_DOMAIN, jobRoleId, keywordId),
        }
    );
}

/**
 * 5.8 POST /api/v1/admin/job-roles/{jobRole}/swap-canonical — สลับให้คำพ้องขึ้นมาเป็นชื่อตำแหน่งงานกลางหลัก
 * @param {number | string} jobRoleId
 * @param {{ keyword_id: number }} payload
 */
export function swapAdminJobRoleCanonical(jobRoleId, payload) {
    return apiClient.post(
        `${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}/swap-canonical`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockSwapCanonical(JOB_ROLE_DOMAIN, jobRoleId, payload),
        }
    );
}

/**
 * 5.9 POST /api/v1/admin/job-roles/{jobRole}/reject — ปฏิเสธชื่อตำแหน่งงานขยะและถอดถอนประกาศงานที่เกี่ยวข้อง
 * @param {number | string} jobRoleId
 * @param {{ rejection_reason: string }} payload
 */
export function rejectAdminJobRole(jobRoleId, payload) {
    return apiClient.post(
        `${ADMIN_BASE}/job-roles/${encodeURIComponent(jobRoleId)}/reject`,
        payload,
        {
            redirectOn401: true,
            mock: () => mockRejectJobRole(jobRoleId, payload),
        }
    );
}

// ===================== Mock Store & Utilities =====================

const COMPANY_STATUS_LABELS = {
    approved: 'อนุมัติแล้ว',
    rejected: 'ไม่อนุมัติ',
};

const POSTING_STATUS_LABELS = {
    draft: 'ฉบับร่าง',
    approved: 'เผยแพร่แล้ว',
    closed: 'ปิดรับสมัคร',
    rejected: 'ไม่อนุมัติ',
};

const SKILL_DOMAIN = {
    categoriesKey: 'skill_categories',
    termsKey: 'skills',
    categoryField: 'skill_category_id',
    countKey: 'canonical_skills_count',
    listPath: `${ADMIN_BASE}/skills`,
    slugPrefix: 'skill',
    entityLabel: 'ทักษะ',
    categoryLabel: 'หมวดหมู่ทักษะ',
    deleteCategoryConflictMessage: 'ไม่สามารถลบหมวดหมู่ที่ยังมีทักษะผูกอยู่ได้ กรุณาย้ายหมวดหมู่ของทักษะก่อน',
    countPostingsForTerm(state, termId) {
        return visiblePostings(state).filter((posting) =>
            posting.skills.some((item) => item.skill_id === termId)
        ).length;
    },
};

const JOB_ROLE_DOMAIN = {
    categoriesKey: 'job_role_categories',
    termsKey: 'job_roles',
    categoryField: 'job_role_category_id',
    countKey: 'canonical_job_roles_count',
    listPath: `${ADMIN_BASE}/job-roles`,
    slugPrefix: 'job-role',
    entityLabel: 'ตำแหน่งงาน',
    categoryLabel: 'หมวดหมู่สายงาน',
    deleteCategoryConflictMessage:
        'ไม่สามารถลบหมวดหมู่ที่ยังมีตำแหน่งงานผูกอยู่ได้ กรุณาย้ายหมวดหมู่ของตำแหน่งงานก่อน',
    countPostingsForTerm(state, termId) {
        return visiblePostings(state).filter((posting) => posting.job_role_id === termId).length;
    },
};

let store = null;

function createSeedState() {
    return {
        companies: structuredClone(adminSeed.companies),
        job_postings: structuredClone(adminSeed.job_postings),
        skill_categories: structuredClone(adminSeed.skill_categories),
        skills: structuredClone(adminSeed.skills),
        job_role_categories: structuredClone(adminSeed.job_role_categories),
        job_roles: structuredClone(adminSeed.job_roles),
    };
}

function loadStore() {
    if (store) {
        return store;
    }

    const reset = new URLSearchParams(globalThis.location?.search ?? '').has('mock_reset');

    try {
        const saved = reset ? null : sessionStorage.getItem(STORE_KEY);
        store = saved ? JSON.parse(saved) : createSeedState();
    } catch {
        store = createSeedState();
    }

    saveStore();

    return store;
}

function saveStore() {
    try {
        sessionStorage.setItem(STORE_KEY, JSON.stringify(store));
    } catch {
        // กรณี sessionStorage ถูกปิดใช้งาน จะเก็บเฉพาะในหน่วยความจำของแท็บปัจจุบัน
    }
}

const bangkokFormatter = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Bangkok',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
});

function nowIso() {
    const p = Object.fromEntries(
        bangkokFormatter.formatToParts(new Date()).map((part) => [part.type, part.value])
    );

    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}:${p.second}+07:00`;
}

function generateSlug(name, prefix, existingItems) {
    const ascii = String(name ?? '')
        .trim()
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');

    const base = ascii || `${prefix}-${Date.now().toString(36)}`;
    let candidate = base;
    let suffix = 2;
    const used = new Set(existingItems.map((item) => item.slug));

    while (used.has(candidate)) {
        candidate = `${base}-${suffix}`;
        suffix += 1;
    }

    return candidate;
}

function buildPagination(
    items,
    { page = 1, per_page = 15, path, extraParams = {}, extraMeta = {} }
) {
    const perPage = Math.min(Math.max(Number(per_page) || 15, 1), 50);
    const lastPage = Math.max(Math.ceil(items.length / perPage), 1);
    const currentPage = Math.min(Math.max(Number(page) || 1, 1), lastPage);
    const pageItems = items.slice((currentPage - 1) * perPage, currentPage * perPage);

    const origin = globalThis.location?.origin ?? 'http://localhost:8000';
    const pageUrl = (number) => {
        const url = new URL(path, origin);
        Object.entries({ ...extraParams, per_page })
            .filter(([, value]) => value !== undefined && value !== null && value !== '')
            .forEach(([key, value]) => url.searchParams.set(key, String(value)));
        url.searchParams.set('page', String(number));

        return url.toString();
    };

    return {
        data: pageItems,
        meta: {
            current_page: currentPage,
            per_page: perPage,
            total: items.length,
            last_page: lastPage,
            ...extraMeta,
        },
        links: {
            first: pageUrl(1),
            last: pageUrl(lastPage),
            prev: currentPage > 1 ? pageUrl(currentPage - 1) : null,
            next: currentPage < lastPage ? pageUrl(currentPage + 1) : null,
        },
    };
}

function validateRejectReason(payload) {
    const reason = String(payload?.rejection_reason ?? '').trim();
    if (!reason) {
        throw mockValidationError({
            rejection_reason: ['กรุณาระบุเหตุผลในการดำเนินการ'],
        });
    }
    if (reason.length > 1000) {
        throw mockValidationError({
            rejection_reason: ['เหตุผลต้องมีความยาวไม่เกิน 1,000 ตัวอักษร'],
        });
    }

    return reason;
}

// ===================== Mock Computed Helpers =====================

function visiblePostings(state) {
    return state.job_postings.filter((posting) => posting.status.value !== 'draft');
}

function activeTermById(terms, id) {
    return terms.find((term) => term.id === id && term.deleted_at === null) ?? null;
}

function resolveTermMapping(terms, categories, categoryField, termId) {
    const raw = terms.find((term) => term.id === termId) ?? null;
    if (!raw) {
        return {
            id: termId,
            display_name: `#${termId}`,
            canonical_id: null,
            canonical_name: null,
            category_name: null,
            is_mapped: false,
            is_pending: false,
            is_counted_eligible: false,
        };
    }

    if (raw.status === 'approved' && raw.canonical_id === null) {
        const category = categories.find((cat) => cat.id === raw[categoryField]) ?? null;
        const active = raw.deleted_at === null;

        return {
            id: raw.id,
            display_name: raw.name,
            canonical_id: active ? raw.id : null,
            canonical_name: active ? raw.name : null,
            category_name: category?.name ?? null,
            is_mapped: active,
            is_pending: false,
            is_counted_eligible: active,
        };
    }

    if (raw.status === 'approved' && raw.canonical_id !== null) {
        const canonical = activeTermById(terms, raw.canonical_id);
        const category = canonical
            ? (categories.find((cat) => cat.id === canonical[categoryField]) ?? null)
            : null;
        const active = raw.deleted_at === null && canonical !== null;

        return {
            id: raw.id,
            display_name: raw.name,
            canonical_id: canonical?.id ?? null,
            canonical_name: canonical?.name ?? null,
            category_name: category?.name ?? null,
            is_mapped: active,
            is_pending: false,
            is_counted_eligible: active,
        };
    }

    return {
        id: raw.id,
        display_name: raw.name,
        canonical_id: null,
        canonical_name: null,
        category_name: null,
        is_mapped: false,
        is_pending: raw.status === 'pending' && raw.deleted_at === null,
        is_counted_eligible: false,
    };
}

function isPostingCountedInStats(state, posting) {
    const statusOk =
        (posting.status.value === 'approved' || posting.status.value === 'closed') &&
        posting.approved_at !== null;
    if (!statusOk) {
        return false;
    }

    const company = state.companies.find((item) => item.id === posting.company_id);
    if (!company || company.status.value !== 'approved') {
        return false;
    }

    if (!Array.isArray(posting.skills) || posting.skills.length === 0) {
        return false;
    }

    const roleMapping = resolveTermMapping(
        state.job_roles,
        state.job_role_categories,
        'job_role_category_id',
        posting.job_role_id
    );
    if (!roleMapping.is_counted_eligible) {
        return false;
    }

    return posting.skills.every(
        (item) =>
            resolveTermMapping(
                state.skills,
                state.skill_categories,
                'skill_category_id',
                item.skill_id
            ).is_counted_eligible
    );
}

function isPostingPendingMapping(state, posting) {
    if (!['approved', 'closed'].includes(posting.status.value) || posting.approved_at === null) {
        return false;
    }

    const company = state.companies.find((item) => item.id === posting.company_id);
    if (!company || company.status.value !== 'approved') {
        return false;
    }

    const roleInfo = resolveTermMapping(
        state.job_roles,
        state.job_role_categories,
        'job_role_category_id',
        posting.job_role_id
    );
    const hasPendingSkill = posting.skills.some(
        (item) =>
            resolveTermMapping(
                state.skills,
                state.skill_categories,
                'skill_category_id',
                item.skill_id
            ).is_pending
    );

    return roleInfo.is_pending || hasPendingSkill;
}

function formatPostingSummary(state, posting) {
    const company = state.companies.find((item) => item.id === posting.company_id);
    const roleInfo = resolveTermMapping(
        state.job_roles,
        state.job_role_categories,
        'job_role_category_id',
        posting.job_role_id
    );
    const unmappedSkillsCount = posting.skills.filter(
        (item) =>
            resolveTermMapping(
                state.skills,
                state.skill_categories,
                'skill_category_id',
                item.skill_id
            ).is_pending
    ).length;

    return {
        id: posting.id,
        title: posting.title,
        company: {
            id: company.id,
            name: company.name,
            status: structuredClone(company.status),
        },
        job_role: {
            id: roleInfo.id,
            display_name: roleInfo.display_name,
            canonical_name: roleInfo.canonical_name,
            is_mapped: roleInfo.is_mapped,
        },
        employment_type: structuredClone(posting.employment_type),
        work_mode: structuredClone(posting.work_mode),
        skills_count: posting.skills.length,
        unmapped_skills_count: unmappedSkillsCount,
        is_counted_in_stats: isPostingCountedInStats(state, posting),
        status: structuredClone(posting.status),
        is_expired: posting.expires_at !== null && Date.parse(posting.expires_at) < Date.now(),
        rejection_reason: posting.rejection_reason,
        approved_at: posting.approved_at,
        closed_at: posting.closed_at,
        expires_at: posting.expires_at,
    };
}

function formatPostingDetail(state, posting) {
    const company = state.companies.find((item) => item.id === posting.company_id);
    const roleInfo = resolveTermMapping(
        state.job_roles,
        state.job_role_categories,
        'job_role_category_id',
        posting.job_role_id
    );

    const skills = posting.skills.map((item) => {
        const skillInfo = resolveTermMapping(
            state.skills,
            state.skill_categories,
            'skill_category_id',
            item.skill_id
        );

        return {
            skill_id: item.skill_id,
            display_name: skillInfo.display_name,
            canonical_id: skillInfo.canonical_id,
            canonical_name: skillInfo.canonical_name,
            is_mapped: skillInfo.is_mapped,
            required_level: structuredClone(item.required_level),
            is_required: item.is_required,
        };
    });

    return {
        id: posting.id,
        title: posting.title,
        description: posting.description,
        company: {
            id: company.id,
            name: company.name,
            contact_email: company.contact_user.email,
            status: structuredClone(company.status),
        },
        job_role: {
            id: roleInfo.id,
            display_name: roleInfo.display_name,
            canonical_id: roleInfo.canonical_id,
            canonical_name: roleInfo.canonical_name,
            category_name: roleInfo.category_name,
            is_mapped: roleInfo.is_mapped,
        },
        employment_type: structuredClone(posting.employment_type),
        work_mode: structuredClone(posting.work_mode),
        location: posting.location,
        salary_min: posting.salary_min,
        salary_max: posting.salary_max,
        positions: posting.positions,
        skills,
        is_counted_in_stats: isPostingCountedInStats(state, posting),
        status: structuredClone(posting.status),
        is_expired: posting.expires_at !== null && Date.parse(posting.expires_at) < Date.now(),
        rejection_reason: posting.rejection_reason,
        reviewed_by_name: posting.reviewed_by_name,
        approved_at: posting.approved_at,
        closed_at: posting.closed_at,
        expires_at: posting.expires_at,
        created_at: posting.created_at,
    };
}

// ===================== Mock Handlers: Section 1 (Dashboard & Stats) =====================

async function mockGetOverview() {
    await wait(350);

    const state = loadStore();
    const postings = visiblePostings(state);
    const unmappedSkills = state.skills
        .filter((item) => item.status === 'pending' && item.deleted_at === null)
        .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at));
    const unmappedRoles = state.job_roles
        .filter((item) => item.status === 'pending' && item.deleted_at === null)
        .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at));

    const canonicalSkills = state.skills.filter(
        (item) =>
            item.status === 'approved' && item.canonical_id === null && item.deleted_at === null
    );
    const canonicalRoles = state.job_roles.filter(
        (item) =>
            item.status === 'approved' && item.canonical_id === null && item.deleted_at === null
    );

    const recentCompanies = [...state.companies]
        .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at))
        .slice(0, 5)
        .map((company) => ({
            id: company.id,
            name: company.name,
            contact_email: company.contact_user.email,
            status: structuredClone(company.status),
            published_postings_count: postings.filter(
                (p) => p.company_id === company.id && p.status.value === 'approved'
            ).length,
            created_at: company.created_at,
        }));

    const recentJobPostings = [...postings]
        .sort(
            (a, b) =>
                Date.parse(b.approved_at ?? b.created_at) -
                Date.parse(a.approved_at ?? a.created_at)
        )
        .slice(0, 5)
        .map((posting) => {
            const company = state.companies.find((c) => c.id === posting.company_id);
            const roleInfo = resolveTermMapping(
                state.job_roles,
                state.job_role_categories,
                'job_role_category_id',
                posting.job_role_id
            );

            return {
                id: posting.id,
                title: posting.title,
                company_name: company?.name ?? '',
                job_role_name: roleInfo.canonical_name ?? roleInfo.display_name,
                status: structuredClone(posting.status),
                is_counted_in_stats: isPostingCountedInStats(state, posting),
                approved_at: posting.approved_at,
            };
        });

    return {
        data: {
            queues: {
                unmapped_skills_count: unmappedSkills.length,
                unmapped_job_roles_count: unmappedRoles.length,
                postings_pending_mapping_count: postings.filter((p) =>
                    isPostingPendingMapping(state, p)
                ).length,
            },
            totals: {
                published_postings_count: postings.filter((p) => p.status.value === 'approved')
                    .length,
                active_companies_count: state.companies.filter((c) => c.status.value === 'approved')
                    .length,
                suspended_companies_count: state.companies.filter(
                    (c) => c.status.value === 'rejected'
                ).length,
                canonical_job_roles_count: canonicalRoles.length,
                canonical_skills_count: canonicalSkills.length,
            },
            recent_unmapped_skills: unmappedSkills.slice(0, 5).map((skill) => ({
                id: skill.id,
                name: skill.name,
                postings_count: SKILL_DOMAIN.countPostingsForTerm(state, skill.id),
                requested_by_company: skill.requested_by?.company_name ?? null,
                created_at: skill.created_at,
            })),
            recent_unmapped_job_roles: unmappedRoles.slice(0, 5).map((role) => ({
                id: role.id,
                name: role.name,
                postings_count: JOB_ROLE_DOMAIN.countPostingsForTerm(state, role.id),
                requested_by_company: role.requested_by?.company_name ?? null,
                created_at: role.created_at,
            })),
            recent_companies: recentCompanies,
            recent_job_postings: recentJobPostings,
        },
    };
}

async function mockRecalculateStats(payload = {}) {
    await wait();

    const state = loadStore();
    const jobRoleId = payload?.job_role_id ?? null;

    if (jobRoleId !== null && jobRoleId !== undefined) {
        const id = Number(jobRoleId);
        const canonical = state.job_roles.find(
            (role) =>
                role.id === id &&
                role.status === 'approved' &&
                role.canonical_id === null &&
                role.deleted_at === null
        );
        if (!Number.isInteger(id) || !canonical) {
            throw mockValidationError({
                job_role_id: ['ตำแหน่งงานกลางที่เลือกไม่ถูกต้อง'],
            });
        }

        return {
            data: {
                scope: 'single',
                job_role_id: id,
                recalculated_at: nowIso(),
            },
            message: `คำนวณสถิติความต้องการทักษะของ '${canonical.name}' ใหม่เรียบร้อยแล้ว`,
        };
    }

    return {
        data: {
            scope: 'all',
            job_role_id: null,
            recalculated_at: nowIso(),
        },
        message: 'คำนวณสถิติความต้องการทักษะใหม่ทั้งหมดเรียบร้อยแล้ว',
    };
}

// ===================== Mock Handlers: Section 2 (Companies) =====================

function findCompanyOrFail(state, companyId) {
    const company = state.companies.find((item) => item.id === Number(companyId));
    if (!company) {
        throw mockError(404, 'NOT_FOUND', 'ไม่พบบริษัทที่ต้องการ');
    }

    return company;
}

async function mockListCompanies({ status, q, page = 1, per_page = 15 } = {}) {
    await wait(350);

    if (status && !['approved', 'rejected'].includes(status)) {
        throw mockValidationError({ status: ['สถานะบริษัทที่ต้องการกรองไม่ถูกต้อง'] });
    }

    const state = loadStore();
    const postings = visiblePostings(state);
    const keyword = q?.trim().toLowerCase() ?? '';

    const filtered = state.companies
        .filter((company) => !status || company.status.value === status)
        .filter(
            (company) =>
                !keyword ||
                company.name.toLowerCase().includes(keyword) ||
                (company.tax_id ?? '').toLowerCase().includes(keyword) ||
                company.contact_user.email.toLowerCase().includes(keyword)
        )
        .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at) || b.id - a.id)
        .map((company) => {
            const companyPostings = postings.filter((p) => p.company_id === company.id);

            return {
                id: company.id,
                name: company.name,
                slug: company.slug,
                contact_name: company.contact_user.name,
                contact_email: company.contact_user.email,
                contact_phone: company.contact_phone,
                website: company.website,
                status: structuredClone(company.status),
                published_postings_count: companyPostings.filter(
                    (p) => p.status.value === 'approved'
                ).length,
                total_postings_count: companyPostings.length,
                rejection_reason: company.rejection_reason,
                reviewed_at: company.reviewed_at,
                created_at: company.created_at,
            };
        });

    const statusCounts = {
        all: state.companies.length,
        approved: state.companies.filter((c) => c.status.value === 'approved').length,
        rejected: state.companies.filter((c) => c.status.value === 'rejected').length,
    };

    return buildPagination(filtered, {
        page,
        per_page,
        path: `${ADMIN_BASE}/companies`,
        extraParams: { status, q },
        extraMeta: { status_counts: statusCounts },
    });
}

async function mockGetCompany(companyId) {
    await wait(300);

    const state = loadStore();
    const company = findCompanyOrFail(state, companyId);
    const companyPostings = visiblePostings(state).filter((p) => p.company_id === company.id);

    return {
        data: {
            id: company.id,
            name: company.name,
            slug: company.slug,
            tax_id: company.tax_id,
            description: company.description,
            website: company.website,
            contact_phone: company.contact_phone,
            contact_user: structuredClone(company.contact_user),
            status: structuredClone(company.status),
            postings_summary: {
                published_postings_count: companyPostings.filter(
                    (p) => p.status.value === 'approved'
                ).length,
                closed_postings_count: companyPostings.filter((p) => p.status.value === 'closed')
                    .length,
                rejected_postings_count: companyPostings.filter(
                    (p) => p.status.value === 'rejected'
                ).length,
            },
            rejection_reason: company.rejection_reason,
            reviewed_by_name: company.reviewed_by_name,
            reviewed_at: company.reviewed_at,
            created_at: company.created_at,
            updated_at: company.updated_at,
        },
    };
}

async function mockSuspendCompany(companyId, payload) {
    await wait();

    const state = loadStore();
    const company = findCompanyOrFail(state, companyId);

    if (company.status.value === 'rejected') {
        throw mockError(409, 'CONFLICT', 'บริษัทนี้ถูกระงับการใช้งานอยู่แล้ว');
    }

    const reason = validateRejectReason(payload);
    const now = nowIso();

    company.status = { value: 'rejected', label: COMPANY_STATUS_LABELS.rejected };
    company.rejection_reason = reason;
    company.reviewed_by_name = 'ผู้ดูแลระบบหลัก';
    company.reviewed_at = now;
    company.updated_at = now;

    const openPostings = state.job_postings.filter(
        (posting) => posting.company_id === company.id && posting.status.value === 'approved'
    );

    openPostings.forEach((posting) => {
        posting.status = { value: 'rejected', label: POSTING_STATUS_LABELS.rejected };
        posting.approved_at = null;
        posting.reviewed_by_name = 'ผู้ดูแลระบบหลัก';
        posting.rejection_reason = `บริษัทถูกระงับการใช้งาน: ${reason}`;
    });

    saveStore();

    return {
        data: {
            company: {
                id: company.id,
                status: structuredClone(company.status),
                rejection_reason: company.rejection_reason,
                reviewed_at: company.reviewed_at,
            },
            unpublished_postings_count: openPostings.length,
        },
        message: `ระงับการใช้งานบริษัทและถอดถอนประกาศงานที่เผยแพร่อยู่ ${openPostings.length} รายการเรียบร้อยแล้ว`,
    };
}

async function mockRestoreCompany(companyId) {
    await wait();

    const state = loadStore();
    const company = findCompanyOrFail(state, companyId);

    if (company.status.value === 'approved') {
        throw mockError(409, 'CONFLICT', 'บริษัทอยู่ในสถานะใช้งานปกติอยู่แล้ว');
    }

    const now = nowIso();
    company.status = { value: 'approved', label: COMPANY_STATUS_LABELS.approved };
    company.rejection_reason = null;
    company.reviewed_by_name = 'ผู้ดูแลระบบหลัก';
    company.reviewed_at = now;
    company.updated_at = now;
    saveStore();

    return {
        data: {
            id: company.id,
            status: structuredClone(company.status),
            rejection_reason: null,
            reviewed_at: now,
        },
        message: 'ปลดระงับการใช้งานบริษัทเรียบร้อยแล้ว',
    };
}

// ===================== Mock Handlers: Section 3 (Job Postings) =====================

function findVisiblePostingOrFail(state, jobPostingId) {
    const posting = visiblePostings(state).find((item) => item.id === Number(jobPostingId));
    if (!posting) {
        throw mockError(404, 'NOT_FOUND', 'ไม่พบประกาศงานที่ต้องการ');
    }

    return posting;
}

async function mockListJobPostings({
    status,
    company_id,
    job_role_id,
    mapping,
    q,
    page = 1,
    per_page = 15,
} = {}) {
    await wait(350);

    if (status && !['approved', 'closed', 'rejected'].includes(status)) {
        throw mockValidationError({ status: ['สถานะประกาศงานที่ต้องการกรองไม่ถูกต้อง'] });
    }
    if (mapping && !['counted', 'pending_mapping'].includes(mapping)) {
        throw mockValidationError({ mapping: ['เงื่อนไขการจัดกลุ่มที่ต้องการกรองไม่ถูกต้อง'] });
    }

    const state = loadStore();
    const allVisible = visiblePostings(state);
    const keyword = q?.trim().toLowerCase() ?? '';
    const targetCompanyId = company_id ? Number(company_id) : null;
    const targetCanonicalRoleId = job_role_id ? Number(job_role_id) : null;

    const filtered = allVisible
        .filter((posting) => !status || posting.status.value === status)
        .filter((posting) => !targetCompanyId || posting.company_id === targetCompanyId)
        .filter((posting) => {
            if (!targetCanonicalRoleId) {
                return true;
            }
            const roleInfo = resolveTermMapping(
                state.job_roles,
                state.job_role_categories,
                'job_role_category_id',
                posting.job_role_id
            );

            return roleInfo.canonical_id === targetCanonicalRoleId;
        })
        .filter((posting) => {
            if (mapping === 'counted') {
                return isPostingCountedInStats(state, posting);
            }
            if (mapping === 'pending_mapping') {
                return isPostingPendingMapping(state, posting);
            }

            return true;
        })
        .filter((posting) => {
            if (!keyword) {
                return true;
            }
            const company = state.companies.find((c) => c.id === posting.company_id);

            return (
                posting.title.toLowerCase().includes(keyword) ||
                (company?.name ?? '').toLowerCase().includes(keyword)
            );
        })
        .sort(
            (a, b) =>
                Date.parse(b.approved_at ?? b.created_at) -
                    Date.parse(a.approved_at ?? a.created_at) || b.id - a.id
        )
        .map((posting) => formatPostingSummary(state, posting));

    const statusCounts = {
        all: allVisible.length,
        approved: allVisible.filter((p) => p.status.value === 'approved').length,
        closed: allVisible.filter((p) => p.status.value === 'closed').length,
        rejected: allVisible.filter((p) => p.status.value === 'rejected').length,
    };

    return buildPagination(filtered, {
        page,
        per_page,
        path: `${ADMIN_BASE}/job-postings`,
        extraParams: { status, company_id, job_role_id, mapping, q },
        extraMeta: { status_counts: statusCounts },
    });
}

async function mockGetJobPosting(jobPostingId) {
    await wait(300);

    const state = loadStore();
    const posting = findVisiblePostingOrFail(state, jobPostingId);

    return {
        data: formatPostingDetail(state, posting),
    };
}

async function mockRejectJobPosting(jobPostingId, payload) {
    await wait();

    const state = loadStore();
    const posting = findVisiblePostingOrFail(state, jobPostingId);

    if (posting.status.value === 'rejected') {
        throw mockError(409, 'CONFLICT', 'ประกาศงานนี้ถูกถอดถอนอยู่แล้ว');
    }

    const reason = validateRejectReason(payload);

    posting.status = { value: 'rejected', label: POSTING_STATUS_LABELS.rejected };
    posting.rejection_reason = reason;
    posting.reviewed_by_name = 'ผู้ดูแลระบบหลัก';
    posting.approved_at = null;
    saveStore();

    return {
        data: {
            id: posting.id,
            status: structuredClone(posting.status),
            is_counted_in_stats: false,
            rejection_reason: reason,
        },
        message: 'ถอดถอนประกาศงานและตัดออกจากสถิติเรียบร้อยแล้ว',
    };
}

// ===================== Mock Handlers: Sections 4 & 5 (Categories, Terms & Keywords) =====================

function formatCategory(state, domain, category) {
    const canonicalCount = state[domain.termsKey].filter(
        (term) =>
            term.status === 'approved' &&
            term.canonical_id === null &&
            term.deleted_at === null &&
            term[domain.categoryField] === category.id
    ).length;

    return {
        id: category.id,
        name: category.name,
        slug: category.slug,
        sort_order: category.sort_order,
        [domain.countKey]: canonicalCount,
    };
}

function formatCanonicalTerm(state, domain, term) {
    const category =
        state[domain.categoriesKey].find((cat) => cat.id === term[domain.categoryField]) ?? null;
    const keywords = state[domain.termsKey]
        .filter(
            (child) =>
                child.status === 'approved' &&
                child.canonical_id === term.id &&
                child.deleted_at === null
        )
        .sort((a, b) => a.name.localeCompare(b.name, 'th'))
        .map((child) => ({
            id: child.id,
            name: child.name,
            postings_count: domain.countPostingsForTerm(state, child.id),
        }));

    const directCount = domain.countPostingsForTerm(state, term.id);
    const keywordsPostingsTotal = keywords.reduce((sum, item) => sum + item.postings_count, 0);

    return {
        id: term.id,
        name: term.name,
        slug: term.slug,
        description: term.description ?? null,
        category: category ? { id: category.id, name: category.name } : null,
        keywords,
        direct_postings_count: directCount,
        total_postings_count: directCount + keywordsPostingsTotal,
        created_at: term.created_at,
    };
}

function formatUnmappedTerm(state, domain, term) {
    return {
        id: term.id,
        name: term.name,
        postings_count: domain.countPostingsForTerm(state, term.id),
        requested_by: term.requested_by
            ? structuredClone(term.requested_by)
            : { user_name: null, company_name: null },
        created_at: term.created_at,
    };
}

function validateCategoryPayload(categories, payload, { excludeId = null } = {}) {
    const errors = {};
    const name = String(payload?.name ?? '').trim();

    if (!name) {
        errors.name = ['กรุณากรอกชื่อหมวดหมู่'];
    } else if (name.length > 255) {
        errors.name = ['ชื่อหมวดหมู่ต้องมีความยาวไม่เกิน 255 ตัวอักษร'];
    } else if (
        categories.some(
            (item) => item.id !== excludeId && item.name.toLowerCase() === name.toLowerCase()
        )
    ) {
        errors.name = ['ชื่อหมวดหมู่นี้มีอยู่ในระบบแล้ว'];
    }

    const rawOrder = payload?.sort_order;
    if (rawOrder !== undefined && rawOrder !== null && rawOrder !== '') {
        const order = Number(rawOrder);
        if (!Number.isInteger(order) || order < 0 || order > 9999) {
            errors.sort_order = ['ลำดับการแสดงผลต้องเป็นจำนวนเต็มระหว่าง 0 ถึง 9999'];
        }
    }

    if (Object.keys(errors).length > 0) {
        throw mockValidationError(errors);
    }

    const maxOrder = Math.max(0, ...categories.map((cat) => cat.sort_order));
    const sortOrder =
        rawOrder === undefined || rawOrder === null || rawOrder === ''
            ? maxOrder + 1
            : Number(rawOrder);

    return { name, sortOrder };
}

async function mockListCategories(domain) {
    await wait(250);

    const state = loadStore();
    const categories = [...state[domain.categoriesKey]]
        .sort((a, b) => a.sort_order - b.sort_order || a.name.localeCompare(b.name, 'th'))
        .map((category) => formatCategory(state, domain, category));

    return { data: categories };
}

async function mockCreateCategory(domain, payload) {
    await wait();

    const state = loadStore();
    const categories = state[domain.categoriesKey];
    const { name, sortOrder } = validateCategoryPayload(categories, payload);

    const category = {
        id: Math.max(0, ...categories.map((item) => item.id)) + 1,
        name,
        slug: generateSlug(name, 'category', categories),
        sort_order: sortOrder,
    };

    categories.push(category);
    saveStore();

    return {
        data: formatCategory(state, domain, category),
        message: `สร้าง${domain.categoryLabel}เรียบร้อยแล้ว`,
    };
}

async function mockUpdateCategory(domain, categoryId, payload) {
    await wait();

    const state = loadStore();
    const categories = state[domain.categoriesKey];
    const category = categories.find((item) => item.id === Number(categoryId));
    if (!category) {
        throw mockError(404, 'NOT_FOUND', `ไม่พบ${domain.categoryLabel}ที่ต้องการ`);
    }

    const { name, sortOrder } = validateCategoryPayload(categories, payload, {
        excludeId: category.id,
    });

    category.name = name;
    if (
        payload?.sort_order !== undefined &&
        payload?.sort_order !== null &&
        payload?.sort_order !== ''
    ) {
        category.sort_order = sortOrder;
    }
    saveStore();

    return {
        data: formatCategory(state, domain, category),
        message: `แก้ไข${domain.categoryLabel}เรียบร้อยแล้ว`,
    };
}

async function mockDeleteCategory(domain, categoryId) {
    await wait();

    const state = loadStore();
    const categories = state[domain.categoriesKey];
    const category = categories.find((item) => item.id === Number(categoryId));
    if (!category) {
        throw mockError(404, 'NOT_FOUND', `ไม่พบ${domain.categoryLabel}ที่ต้องการ`);
    }

    // ตรวจรวมรายการที่ถูก Soft Delete แล้ว (withTrashed) ตามสัญญา 4.3 / 5
    const hasLinkedTerms = state[domain.termsKey].some(
        (term) => term[domain.categoryField] === category.id
    );
    if (hasLinkedTerms) {
        throw mockError(409, 'CONFLICT', domain.deleteCategoryConflictMessage);
    }

    state[domain.categoriesKey] = categories.filter((item) => item.id !== category.id);
    saveStore();

    return {
        data: null,
        message: `ลบ${domain.categoryLabel}เรียบร้อยแล้ว`,
    };
}

async function mockListTerms(
    domain,
    { group = 'canonical', category_id, q, page = 1, per_page = 15 } = {}
) {
    await wait(350);

    if (group && !['canonical', 'unmapped'].includes(group)) {
        throw mockValidationError({ group: ['กลุ่มข้อมูลที่ต้องการแสดงไม่ถูกต้อง'] });
    }

    const state = loadStore();
    const terms = state[domain.termsKey].filter((item) => item.deleted_at === null);
    const canonicalTerms = terms.filter(
        (item) => item.status === 'approved' && item.canonical_id === null
    );
    const unmappedTerms = terms.filter((item) => item.status === 'pending');

    const keyword = q?.trim().toLowerCase() ?? '';
    const targetCategoryId = category_id ? Number(category_id) : null;
    const groupCounts = {
        canonical: canonicalTerms.length,
        unmapped: unmappedTerms.length,
    };

    if (group === 'unmapped') {
        const filtered = unmappedTerms
            .filter((item) => !keyword || item.name.toLowerCase().includes(keyword))
            .sort((a, b) => Date.parse(b.created_at) - Date.parse(a.created_at) || b.id - a.id)
            .map((item) => formatUnmappedTerm(state, domain, item));

        return buildPagination(filtered, {
            page,
            per_page,
            path: domain.listPath,
            extraParams: { group, q },
            extraMeta: { group_counts: groupCounts },
        });
    }

    const filtered = canonicalTerms
        .filter((item) => !targetCategoryId || item[domain.categoryField] === targetCategoryId)
        .map((item) => formatCanonicalTerm(state, domain, item))
        .filter(
            (formatted) =>
                !keyword ||
                formatted.name.toLowerCase().includes(keyword) ||
                formatted.keywords.some((kw) => kw.name.toLowerCase().includes(keyword))
        )
        .sort((a, b) => a.name.localeCompare(b.name, 'th'));

    return buildPagination(filtered, {
        page,
        per_page,
        path: domain.listPath,
        extraParams: { group: group === 'canonical' ? undefined : group, category_id, q },
        extraMeta: { group_counts: groupCounts },
    });
}

function validateCanonicalTermPayload(
    state,
    domain,
    payload,
    { excludeId = null, allowKeywords = false } = {}
) {
    const errors = {};
    const terms = state[domain.termsKey];
    const categories = state[domain.categoriesKey];
    const name = String(payload?.name ?? '').trim();

    if (!name) {
        errors.name = [`กรุณากรอกชื่อ${domain.entityLabel}`];
    } else if (name.length > 255) {
        errors.name = [`ชื่อ${domain.entityLabel}ต้องมีความยาวไม่เกิน 255 ตัวอักษร`];
    } else if (
        terms.some(
            (item) => item.id !== excludeId && item.name.toLowerCase() === name.toLowerCase()
        )
    ) {
        errors.name = [`ชื่อ${domain.entityLabel}นี้มีอยู่ในระบบแล้ว`];
    }

    const rawCategoryId = payload?.[domain.categoryField];
    const categoryId = Number(rawCategoryId);
    if (
        rawCategoryId === undefined ||
        rawCategoryId === null ||
        rawCategoryId === '' ||
        !Number.isInteger(categoryId) ||
        !categories.some((cat) => cat.id === categoryId)
    ) {
        errors[domain.categoryField] = [`กรุณาเลือก${domain.categoryLabel}`];
    }

    const description =
        payload?.description === null || payload?.description === undefined
            ? null
            : String(payload.description).trim() || null;
    if (description && description.length > 2000) {
        errors.description = ['คำอธิบายต้องมีความยาวไม่เกิน 2,000 ตัวอักษร'];
    }

    const cleanedKeywords = [];
    if (allowKeywords && payload?.keywords !== undefined && payload?.keywords !== null) {
        if (!Array.isArray(payload.keywords)) {
            errors.keywords = ['รูปแบบรายการคำพ้องไม่ถูกต้อง'];
        } else if (payload.keywords.length > 20) {
            errors.keywords = ['ระบุคำพ้องได้สูงสุด 20 รายการ'];
        } else {
            const seen = new Set([name.toLowerCase()]);
            payload.keywords.forEach((kw, index) => {
                const kwName = String(kw ?? '').trim();
                const fieldKey = `keywords.${index}`;
                if (!kwName || kwName.length > 255) {
                    errors[fieldKey] = ['คำพ้องต้องไม่ว่างและไม่เกิน 255 ตัวอักษร'];
                } else if (
                    seen.has(kwName.toLowerCase()) ||
                    terms.some((item) => item.name.toLowerCase() === kwName.toLowerCase())
                ) {
                    errors[fieldKey] = [`คำพ้อง '${kwName}' ซ้ำกับรายการที่มีอยู่ในระบบแล้ว`];
                } else {
                    seen.add(kwName.toLowerCase());
                    cleanedKeywords.push(kwName);
                }
            });
        }
    }

    if (Object.keys(errors).length > 0) {
        throw mockValidationError(errors);
    }

    return { name, categoryId, description, keywords: cleanedKeywords };
}

function findCanonicalTermOrFail(state, domain, termId) {
    const term = state[domain.termsKey].find(
        (item) =>
            item.id === Number(termId) &&
            item.status === 'approved' &&
            item.canonical_id === null &&
            item.deleted_at === null
    );
    if (!term) {
        throw mockError(404, 'NOT_FOUND', `ไม่พบรายการกลาง${domain.entityLabel}ที่ต้องการ`);
    }

    return term;
}

async function mockCreateTerm(domain, payload) {
    await wait();

    const state = loadStore();
    const terms = state[domain.termsKey];
    const { name, categoryId, description, keywords } = validateCanonicalTermPayload(
        state,
        domain,
        payload,
        { allowKeywords: true }
    );

    const now = nowIso();
    let nextId = Math.max(0, ...terms.map((item) => item.id)) + 1;
    const canonical = {
        id: nextId,
        name,
        slug: generateSlug(name, domain.slugPrefix, terms),
        description,
        [domain.categoryField]: categoryId,
        canonical_id: null,
        status: 'approved',
        requested_by: null,
        deleted_at: null,
        created_at: now,
    };
    terms.push(canonical);

    keywords.forEach((kwName) => {
        nextId += 1;
        terms.push({
            id: nextId,
            name: kwName,
            slug: generateSlug(kwName, domain.slugPrefix, terms),
            description: null,
            [domain.categoryField]: null,
            canonical_id: canonical.id,
            status: 'approved',
            requested_by: null,
            deleted_at: null,
            created_at: now,
        });
    });

    saveStore();

    return {
        data: formatCanonicalTerm(state, domain, canonical),
        message: `สร้างรายการ${domain.entityLabel}เรียบร้อยแล้ว`,
    };
}

async function mockUpdateTerm(domain, termId, payload) {
    await wait();

    const state = loadStore();
    const canonical = findCanonicalTermOrFail(state, domain, termId);
    const { name, categoryId, description } = validateCanonicalTermPayload(state, domain, payload, {
        excludeId: canonical.id,
    });

    canonical.name = name;
    canonical[domain.categoryField] = categoryId;
    canonical.description = description;
    saveStore();

    return {
        data: formatCanonicalTerm(state, domain, canonical),
        message: `แก้ไขรายการ${domain.entityLabel}เรียบร้อยแล้ว`,
    };
}

async function mockDeleteTerm(domain, termId) {
    await wait();

    const state = loadStore();
    const canonical = findCanonicalTermOrFail(state, domain, termId);
    const now = nowIso();

    canonical.deleted_at = now;
    state[domain.termsKey]
        .filter((child) => child.canonical_id === canonical.id && child.deleted_at === null)
        .forEach((child) => {
            child.deleted_at = now;
        });

    saveStore();

    return {
        data: null,
        message: `ลบรายการ${domain.entityLabel}เรียบร้อยแล้ว`,
    };
}

async function mockMapTerm(domain, termId, payload) {
    await wait();

    const state = loadStore();
    const terms = state[domain.termsKey];
    const source = terms.find(
        (item) =>
            item.id === Number(termId) &&
            item.deleted_at === null &&
            ['pending', 'approved'].includes(item.status)
    );
    if (!source) {
        throw mockError(404, 'NOT_FOUND', `ไม่พบรายการ${domain.entityLabel}ที่ต้องการจัดกลุ่ม`);
    }

    const mode = payload?.mode;
    if (!['promote_canonical', 'map_keyword'].includes(mode)) {
        throw mockValidationError({
            mode: ['กรุณาระบุรูปแบบการจัดกลุ่มให้ถูกต้อง'],
        });
    }

    if (mode === 'promote_canonical') {
        if (source.status !== 'pending') {
            throw mockError(409, 'CONFLICT', 'ตั้งเป็นรายการกลางใหม่ได้เฉพาะคำใหม่ที่รอจัดกลุ่มเท่านั้น');
        }

        const { name, categoryId, description } = validateCanonicalTermPayload(
            state,
            domain,
            {
                ...payload,
                name: payload?.name ?? source.name,
            },
            { excludeId: source.id }
        );

        source.name = name;
        source[domain.categoryField] = categoryId;
        source.description = description;
        source.canonical_id = null;
        source.status = 'approved';
        saveStore();

        return {
            data: formatCanonicalTerm(state, domain, source),
            message: `ตั้ง '${source.name}' เป็นรายการกลางใหม่เรียบร้อยแล้ว`,
        };
    }

    // mode === 'map_keyword'
    const targetId = Number(payload?.canonical_id);
    const target = terms.find(
        (item) =>
            item.id === targetId &&
            item.status === 'approved' &&
            item.canonical_id === null &&
            item.deleted_at === null
    );
    if (!Number.isInteger(targetId) || !target || target.id === source.id) {
        throw mockValidationError({
            canonical_id: [`กรุณาเลือกรายการกลาง${domain.entityLabel}ปลายทางที่ถูกต้อง`],
        });
    }

    // ย้ายคำพ้องลูกทั้งหมดของ source (ถ้ามี) ไปชี้ target เพื่อรักษาความสัมพันธ์ 1 ระดับ
    terms
        .filter((child) => child.canonical_id === source.id && child.deleted_at === null)
        .forEach((child) => {
            child.canonical_id = target.id;
        });

    source.canonical_id = target.id;
    source[domain.categoryField] = null;
    source.description = null;
    source.status = 'approved';
    saveStore();

    return {
        data: formatCanonicalTerm(state, domain, target),
        message: `จัดกลุ่มคำพ้องเข้ากับ '${target.name}' เรียบร้อยแล้ว`,
    };
}

async function mockAddKeyword(domain, termId, payload) {
    await wait();

    const state = loadStore();
    const terms = state[domain.termsKey];
    const canonical = findCanonicalTermOrFail(state, domain, termId);
    const kwName = String(payload?.name ?? '').trim();

    if (!kwName) {
        throw mockValidationError({ name: ['กรุณากรอกคำพ้องที่ต้องการเพิ่ม'] });
    }
    if (kwName.length > 255) {
        throw mockValidationError({ name: ['คำพ้องต้องมีความยาวไม่เกิน 255 ตัวอักษร'] });
    }
    if (terms.some((item) => item.name.toLowerCase() === kwName.toLowerCase())) {
        throw mockValidationError({ name: [`คำว่า '${kwName}' มีอยู่ในระบบแล้ว`] });
    }

    const nextId = Math.max(0, ...terms.map((item) => item.id)) + 1;
    terms.push({
        id: nextId,
        name: kwName,
        slug: generateSlug(kwName, domain.slugPrefix, terms),
        description: null,
        [domain.categoryField]: null,
        canonical_id: canonical.id,
        status: 'approved',
        requested_by: null,
        deleted_at: null,
        created_at: nowIso(),
    });
    saveStore();

    return {
        data: formatCanonicalTerm(state, domain, canonical),
        message: `เพิ่มคำพ้อง '${kwName}' เรียบร้อยแล้ว`,
    };
}

async function mockRemoveKeyword(domain, termId, keywordId) {
    await wait();

    const state = loadStore();
    const canonical = findCanonicalTermOrFail(state, domain, termId);
    const keyword = state[domain.termsKey].find(
        (item) =>
            item.id === Number(keywordId) &&
            item.canonical_id === canonical.id &&
            item.deleted_at === null
    );
    if (!keyword) {
        throw mockError(404, 'NOT_FOUND', 'ไม่พบคำพ้องที่ต้องการลบในกลุ่มนี้');
    }

    const usageCount = domain.countPostingsForTerm(state, keyword.id);
    let message = `ลบคำพ้อง '${keyword.name}' เรียบร้อยแล้ว`;

    if (usageCount === 0) {
        state[domain.termsKey] = state[domain.termsKey].filter((item) => item.id !== keyword.id);
    } else {
        // มีประกาศงานใช้งานอยู่ → ปลดกลับไปคิว unmapped เพื่อไม่ให้กระทบคำดิบบนประกาศเดิม
        keyword.canonical_id = null;
        keyword.status = 'pending';
        message = `ถอดคำพ้อง '${keyword.name}' กลับไปยังคิวรอจัดกลุ่มเรียบร้อยแล้ว`;
    }

    saveStore();

    return {
        data: formatCanonicalTerm(state, domain, canonical),
        message,
    };
}

async function mockSwapCanonical(domain, termId, payload) {
    await wait();

    const state = loadStore();
    const oldCanonical = findCanonicalTermOrFail(state, domain, termId);
    const targetKeywordId = Number(payload?.keyword_id);
    const newCanonical = state[domain.termsKey].find(
        (item) =>
            item.id === targetKeywordId &&
            item.canonical_id === oldCanonical.id &&
            item.status === 'approved' &&
            item.deleted_at === null
    );

    if (!Number.isInteger(targetKeywordId) || !newCanonical) {
        throw mockValidationError({
            keyword_id: ['กรุณาเลือกคำพ้องที่อยู่ในกลุ่มนี้'],
        });
    }

    // ยกคำพ้องขึ้นเป็นรายการกลางหลัก รับช่วงหมวดหมู่และคำอธิบายจากตัวเดิม
    newCanonical.canonical_id = null;
    newCanonical[domain.categoryField] = oldCanonical[domain.categoryField];
    newCanonical.description = oldCanonical.description;

    // ย้ายพี่น้องคำพ้องทั้งหมดและตัวเดิมให้ชี้มาหาชื่อหลักใหม่
    state[domain.termsKey]
        .filter(
            (item) =>
                item.canonical_id === oldCanonical.id &&
                item.id !== newCanonical.id &&
                item.deleted_at === null
        )
        .forEach((sibling) => {
            sibling.canonical_id = newCanonical.id;
        });

    oldCanonical.canonical_id = newCanonical.id;
    oldCanonical[domain.categoryField] = null;
    oldCanonical.description = null;
    saveStore();

    return {
        data: formatCanonicalTerm(state, domain, newCanonical),
        message: `สลับ '${newCanonical.name}' ขึ้นเป็นชื่อรายการกลางหลักเรียบร้อยแล้ว`,
    };
}

async function mockRejectSkill(skillId) {
    await wait();

    const state = loadStore();
    const skill = state.skills.find(
        (item) => item.id === Number(skillId) && item.deleted_at === null
    );
    if (!skill) {
        throw mockError(404, 'NOT_FOUND', 'ไม่พบคำทักษะที่ต้องการ');
    }
    if (skill.status !== 'pending') {
        throw mockError(409, 'CONFLICT', 'ปฏิเสธได้เฉพาะคำทักษะใหม่ที่อยู่ในสถานะรอจัดกลุ่มเท่านั้น');
    }

    let detachedCount = 0;
    state.job_postings.forEach((posting) => {
        const before = posting.skills.length;
        posting.skills = posting.skills.filter((item) => item.skill_id !== skill.id);
        if (posting.skills.length < before) {
            detachedCount += 1;
        }
    });

    skill.status = 'rejected';
    saveStore();

    return {
        data: {
            id: skill.id,
            detached_postings_count: detachedCount,
        },
        message: `ปฏิเสธคำทักษะและถอดออกจากประกาศงาน ${detachedCount} รายการเรียบร้อยแล้ว`,
    };
}

async function mockRejectJobRole(jobRoleId, payload) {
    await wait();

    const state = loadStore();
    const role = state.job_roles.find(
        (item) => item.id === Number(jobRoleId) && item.deleted_at === null
    );
    if (!role) {
        throw mockError(404, 'NOT_FOUND', 'ไม่พบคำตำแหน่งงานที่ต้องการ');
    }
    if (role.status !== 'pending') {
        throw mockError(409, 'CONFLICT', 'ปฏิเสธได้เฉพาะคำตำแหน่งงานใหม่ที่อยู่ในสถานะรอจัดกลุ่มเท่านั้น');
    }

    const reason = validateRejectReason(payload);

    let unpublishedCount = 0;
    state.job_postings
        .filter((posting) => posting.job_role_id === role.id && posting.status.value !== 'draft')
        .forEach((posting) => {
            if (posting.status.value !== 'rejected') {
                unpublishedCount += 1;
            }
            posting.status = { value: 'rejected', label: POSTING_STATUS_LABELS.rejected };
            posting.approved_at = null;
            posting.reviewed_by_name = 'ผู้ดูแลระบบหลัก';
            posting.rejection_reason = reason;
        });

    role.status = 'rejected';
    saveStore();

    return {
        data: {
            id: role.id,
            unpublished_postings_count: unpublishedCount,
        },
        message: `ปฏิเสธคำตำแหน่งงานและถอดถอนประกาศงานที่เกี่ยวข้อง ${unpublishedCount} รายการเรียบร้อยแล้ว`,
    };
}
