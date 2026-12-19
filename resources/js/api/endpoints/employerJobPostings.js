import { apiClient } from '../client.js';
import { mockCompanyStatus, mockError, mockValidationError, wait } from '../mockUtils.js';
import {
    EMPLOYMENT_TYPE_OPTIONS,
    JOB_POSTING_STATUS_OPTIONS,
    SKILL_LEVEL_OPTIONS,
    WORK_MODE_OPTIONS,
    optionLabel,
} from '../../utils/jobPosting.js';
import listMock from '../../mocks/employer-job-postings.json';
import detailMock from '../../mocks/employer-job-posting-detail.json';
import skillsMock from '../../mocks/skills.json';
import jobRolesMock from '../../mocks/job-roles.json';

/*
 * สัญญา API: docs/api/employer-job-postings.md
 * ข้อตกลงฝั่ง FE: docs/fe/employer-job-postings.md ข้อ 2.1
 *
 * ============================== Mock mode (VITE_USE_MOCKS=true) ==============================
 * - ข้อมูลถูกเก็บใน sessionStorage: สร้าง/แก้ไข/เปลี่ยนสถานะ/ลบ แล้วเปลี่ยนหน้าข้อมูลยังอยู่
 *   ล้างกลับเป็นค่าเริ่มต้นด้วย ?mock_reset=1 บน URL
 * - สถานะบริษัท: ?mock_company_status=pending|approved|rejected (ค่าเริ่มต้น approved — ดู mockUtils.js)
 * - จำลอง Error ตามกฎในสัญญา: 403 (สิทธิ์บริษัท), 404 (ไม่พบ), 409 (ผิดสถานะประกาศ), 422 (Validation)
 * - ประกาศ #104 มีทักษะที่ถูกปิดใช้งาน (is_available: false) ไว้ทดสอบป้ายเตือนและโหมดคัดลอก
 * =============================================================================================
 */

const BASE_PATH = '/api/v1/employer/job-postings';

// ===================== Public API (ห้าม Component เรียก fetch() เอง) =====================

/**
 * @param {{ status?: string, q?: string, page?: number, per_page?: number }} params
 * @returns {Promise<{ data: object[], meta: object, links: object }>} meta มี status_counts เสมอ
 */
export function listEmployerJobPostings(params = {}) {
    return apiClient.get(BASE_PATH, {
        params,
        redirectOn401: true,
        mock: () => mockList(params),
    });
}

/** @returns {Promise<{ data: object }>} EmployerJobPostingDetail */
export function getEmployerJobPosting(id) {
    return apiClient.get(`${BASE_PATH}/${encodeURIComponent(id)}`, {
        redirectOn401: true,
        mock: () => mockGet(id),
    });
}

/**
 * @param {object} payload ดูฟิลด์ใน docs/api/employer-job-postings.md ข้อ 3 (ต้องมี action: 'save_draft' | 'submit')
 * @returns {Promise<{ data: object, message: string }>} (201)
 */
export function createEmployerJobPosting(payload) {
    return apiClient.post(BASE_PATH, payload, { mock: () => mockCreate(payload) });
}

/** @returns {Promise<{ data: object, message: string }>} */
export function updateEmployerJobPosting(id, payload) {
    return apiClient.put(`${BASE_PATH}/${encodeURIComponent(id)}`, payload, {
        mock: () => mockUpdate(id, payload),
    });
}

/** ปุ่มลัด: ส่งขออนุมัติ (draft / rejected → pending) */
export function submitEmployerJobPosting(id) {
    return apiClient.post(`${BASE_PATH}/${encodeURIComponent(id)}/submit`, undefined, {
        redirectOn401: true,
        mock: () => mockSubmit(id),
    });
}

/** ปุ่มลัด: ดึงกลับเป็นฉบับร่าง (pending → draft) */
export function withdrawEmployerJobPosting(id) {
    return apiClient.post(`${BASE_PATH}/${encodeURIComponent(id)}/withdraw`, undefined, {
        redirectOn401: true,
        mock: () => mockWithdraw(id),
    });
}

/** ปุ่มลัด: ปิดรับสมัคร (approved → closed) */
export function closeEmployerJobPosting(id) {
    return apiClient.post(`${BASE_PATH}/${encodeURIComponent(id)}/close`, undefined, {
        redirectOn401: true,
        mock: () => mockClose(id),
    });
}

/** ลบประกาศ (Soft Delete) — คืน { data: null, message } */
export function deleteEmployerJobPosting(id) {
    return apiClient.delete(`${BASE_PATH}/${encodeURIComponent(id)}`, {
        redirectOn401: true,
        mock: () => mockDelete(id),
    });
}

// ===================== Mock: ข้อมูลตั้งต้นและที่เก็บข้อมูล =====================

const STORE_KEY = 'itjobpath:mock:employer-job-postings:v1';

/** ทักษะที่ "ถูก Admin ปิดใช้งานแล้ว" — ไม่มีใน skills.json (ใช้ทดสอบ is_available: false) */
const UNAVAILABLE_SKILLS = {
    99: {
        name: 'jQuery และ DOM Scripting',
        slug: 'jquery-dom-scripting',
        category_name: 'การพัฒนาซอฟต์แวร์และระบบ',
    },
};

/** รายละเอียด + ทักษะตั้งต้นของประกาศในรายการ (ยกเว้น #101 ที่ใช้ employer-job-posting-detail.json) */
const SEED_DETAILS = {
    105: {
        description: 'พัฒนาและดูแลระบบหลังบ้านด้วย Laravel\n\n(ฉบับร่าง — รอเพิ่มรายละเอียดหน้าที่และวิธีสมัครงาน)',
        skills: [
            { skill_id: 3, required_level: 3, is_required: true },
            { skill_id: 1, required_level: 2, is_required: false },
        ],
    },
    103: {
        description:
            'จัดทำบัญชีและปิดงบการเงินรายเดือนตามมาตรฐาน TFRS\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local',
        skills: [
            { skill_id: 13, required_level: 3, is_required: true },
            { skill_id: 21, required_level: 3, is_required: false },
        ],
    },
    104: {
        description:
            'พัฒนาหน้าเว็บด้วย Tailwind CSS และ Alpine.js ร่วมกับทีม Backend\n\nวิธีสมัครงาน: ส่ง Portfolio มาที่ hr@techcorp.local',
        skills: [
            { skill_id: 1, required_level: 2, is_required: true },
            { skill_id: 21, required_level: 3, is_required: true },
            { skill_id: 99, required_level: 2, is_required: false },
        ],
    },
    102: {
        description:
            'ฝึกงานพัฒนา API ภายใต้การดูแลของพี่เลี้ยง ระยะเวลา 4 เดือน\n\nวิธีสมัครงาน: ส่งเรซูเม่และใบรับรองนักศึกษามาที่ hr@techcorp.local',
        skills: [
            { skill_id: 3, required_level: 2, is_required: true },
            { skill_id: 2, required_level: 1, is_required: false },
        ],
    },
    100: {
        description:
            'นักศึกษาสหกิจศึกษาร่วมพัฒนาระบบภายในองค์กร\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local',
        skills: [
            { skill_id: 3, required_level: 2, is_required: true },
            { skill_id: 21, required_level: 2, is_required: false },
        ],
    },
};

let store = null;

function seedPostings() {
    return listMock.data.map((summary) => {
        if (summary.id === detailMock.data.id) {
            return structuredClone(detailMock.data);
        }

        const seed = SEED_DETAILS[summary.id] ?? { description: summary.title, skills: [] };

        return {
            ...structuredClone(summary),
            description: seed.description,
            skills: seed.skills.map(buildSkill),
        };
    });
}

function loadStore() {
    if (store) {
        return store;
    }

    const reset = new URLSearchParams(globalThis.location?.search ?? '').has('mock_reset');

    try {
        const saved = reset ? null : sessionStorage.getItem(STORE_KEY);
        store = saved ? JSON.parse(saved) : { postings: seedPostings() };
    } catch {
        store = { postings: seedPostings() };
    }

    saveStore();

    return store;
}

function saveStore() {
    try {
        sessionStorage.setItem(STORE_KEY, JSON.stringify(store));
    } catch {
        // ไม่มี sessionStorage (เช่น Private mode) — ข้อมูลจะอยู่จนกว่าจะโหลดหน้าใหม่
    }
}

// ===================== Mock: ตัวช่วยแปลงข้อมูล =====================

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

function bangkokParts(date = new Date()) {
    return Object.fromEntries(
        bangkokFormatter.formatToParts(date).map((part) => [part.type, part.value])
    );
}

function nowIso() {
    const p = bangkokParts();

    return `${p.year}-${p.month}-${p.day}T${p.hour}:${p.minute}:${p.second}+07:00`;
}

function todayYmd() {
    const p = bangkokParts();

    return `${p.year}-${p.month}-${p.day}`;
}

function isValidYmd(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
        return false;
    }

    const date = new Date(`${value}T00:00:00Z`);

    return !Number.isNaN(date.getTime()) && date.toISOString().startsWith(value);
}

function statusObject(value) {
    return { value, label: optionLabel(JOB_POSTING_STATUS_OPTIONS, value) };
}

function findApprovedSkill(skillId) {
    return skillsMock.data.find((skill) => skill.id === skillId) ?? null;
}

function findApprovedJobRole(jobRoleId) {
    return jobRolesMock.list.data.find((role) => role.id === jobRoleId) ?? null;
}

/** แปลง { skill_id, required_level, is_required } เป็นรูปแบบ skills[] ใน EmployerJobPostingDetail */
function buildSkill({ skill_id, required_level, is_required }) {
    const skill = findApprovedSkill(skill_id);
    const unavailable = UNAVAILABLE_SKILLS[skill_id];

    return {
        skill_id,
        name: skill?.name ?? unavailable?.name ?? `ทักษะ #${skill_id}`,
        slug: skill?.slug ?? unavailable?.slug ?? `skill-${skill_id}`,
        category_name: skill?.category.name ?? unavailable?.category_name ?? null,
        required_level: {
            value: required_level,
            label: optionLabel(SKILL_LEVEL_OPTIONS, required_level),
        },
        is_required,
        is_available: skill !== null,
    };
}

/** คำนวณ is_expired ใหม่ทุกครั้งที่อ่าน (เทียบกับเวลาปัจจุบันจริง) */
function withComputed(posting) {
    return {
        ...structuredClone(posting),
        is_expired: posting.expires_at !== null && Date.parse(posting.expires_at) < Date.now(),
    };
}

function toSummary(posting) {
    const { description, skills, ...summary } = withComputed(posting);

    return summary;
}

function findPostingOrFail(id) {
    const posting = loadStore().postings.find((item) => item.id === Number(id));
    if (!posting) {
        throw mockError(404, 'NOT_FOUND', 'ไม่พบประกาศงานที่ต้องการ');
    }

    return posting;
}

// ===================== Mock: สิทธิ์ตามสถานะบริษัท (403) =====================

function assertCanModify(action) {
    const companyStatus = mockCompanyStatus();

    if (companyStatus === 'rejected') {
        throw mockError(403, 'FORBIDDEN', 'บริษัทของคุณไม่ผ่านการอนุมัติ จึงไม่สามารถสร้างหรือแก้ไขประกาศงานได้');
    }

    if (companyStatus === 'pending' && action === 'submit') {
        throw mockError(
            403,
            'FORBIDDEN',
            'บริษัทของคุณอยู่ระหว่างรอการตรวจสอบ จึงยังไม่สามารถส่งประกาศงานเพื่อขออนุมัติได้'
        );
    }
}

// ===================== Mock: Validation (422) ตามตารางฟิลด์ในสัญญาข้อ 3 =====================

const STRING_LIMITS = { title: 255, location: 255, description: 10000 };

function validatePayload(payload, { existing = null } = {}) {
    const errors = {};
    const add = (field, message) => {
        errors[field] ??= [];
        errors[field].push(message);
    };
    const isInt = (value) => Number.isInteger(value);
    const isSubmit = payload.action === 'submit';

    if (!['save_draft', 'submit'].includes(payload.action)) {
        add('action', 'กรุณาระบุการดำเนินการให้ถูกต้อง');
    }

    if (!String(payload.title ?? '').trim()) {
        add('title', 'กรุณากรอกชื่อตำแหน่งงาน');
    } else if (payload.title.length > STRING_LIMITS.title) {
        add('title', 'ชื่อตำแหน่งงานต้องไม่เกิน 255 ตัวอักษร');
    }

    if (
        payload.job_role_id === null ||
        payload.job_role_id === undefined ||
        payload.job_role_id === ''
    ) {
        add('job_role_id', 'กรุณาเลือกกลุ่มตำแหน่งงาน');
    } else if (!isInt(payload.job_role_id) || !findApprovedJobRole(payload.job_role_id)) {
        add('job_role_id', 'กลุ่มตำแหน่งงานที่เลือกไม่พร้อมใช้งาน กรุณาเลือกใหม่');
    }

    if (!String(payload.description ?? '').trim()) {
        add('description', 'กรุณากรอกรายละเอียดงาน');
    } else if (payload.description.length > STRING_LIMITS.description) {
        add('description', 'รายละเอียดงานต้องไม่เกิน 10,000 ตัวอักษร');
    }

    if (!optionLabel(EMPLOYMENT_TYPE_OPTIONS, payload.employment_type)) {
        add('employment_type', 'กรุณาเลือกประเภทการจ้างงาน');
    }

    if (!optionLabel(WORK_MODE_OPTIONS, payload.work_mode)) {
        add('work_mode', 'กรุณาเลือกรูปแบบการทำงาน');
    }

    if (payload.location && String(payload.location).length > STRING_LIMITS.location) {
        add('location', 'สถานที่ปฏิบัติงานต้องไม่เกิน 255 ตัวอักษร');
    }

    for (const field of ['salary_min', 'salary_max']) {
        const value = payload[field];
        if (value !== null && value !== undefined && (!isInt(value) || value < 0)) {
            add(field, 'เงินเดือนต้องเป็นจำนวนเต็มตั้งแต่ 0 ขึ้นไป');
        }
    }

    if (
        isInt(payload.salary_min) &&
        isInt(payload.salary_max) &&
        payload.salary_max < payload.salary_min
    ) {
        add('salary_max', 'เงินเดือนขั้นสูงต้องมากกว่าหรือเท่ากับเงินเดือนขั้นต่ำ');
    }

    if (!isInt(payload.positions) || payload.positions < 1 || payload.positions > 999) {
        add('positions', 'จำนวนอัตราต้องอยู่ระหว่าง 1 ถึง 999');
    }

    const expiresAt = payload.expires_at || null;
    if (expiresAt !== null) {
        const changed = expiresAt !== (existing?.expires_at?.slice(0, 10) ?? null);
        const mustCheckToday = !existing || changed || isSubmit;

        if (!isValidYmd(expiresAt)) {
            add('expires_at', 'รูปแบบวันปิดรับสมัครไม่ถูกต้อง');
        } else if (mustCheckToday && expiresAt < todayYmd()) {
            add('expires_at', 'วันปิดรับสมัครต้องเป็นวันนี้หรือหลังจากนี้');
        }
    }

    const skills = payload.skills ?? [];
    if (!Array.isArray(skills)) {
        add('skills', 'รูปแบบรายการทักษะไม่ถูกต้อง');
    } else {
        if (skills.length > 15) {
            add('skills', 'เลือกทักษะได้สูงสุด 15 รายการ');
        }

        if (isSubmit && skills.length === 0) {
            add('skills', 'กรุณาเลือกทักษะที่ต้องการอย่างน้อย 1 รายการก่อนส่งขออนุมัติ');
        } else if (isSubmit && !skills.some((skill) => skill?.is_required === true)) {
            add('skills', 'กรุณากำหนดทักษะจำเป็นอย่างน้อย 1 รายการก่อนส่งขออนุมัติ');
        }

        const seen = new Set();
        skills.forEach((skill, index) => {
            const prefix = `skills.${index}`;

            if (!isInt(skill?.skill_id)) {
                add(`${prefix}.skill_id`, 'กรุณาเลือกทักษะ');
            } else if (seen.has(skill.skill_id)) {
                add(`${prefix}.skill_id`, 'เลือกทักษะนี้ซ้ำแล้ว');
            } else if (!findApprovedSkill(skill.skill_id)) {
                add(`${prefix}.skill_id`, 'ทักษะนี้ถูกปิดใช้งานแล้ว กรุณานำออกจากประกาศ');
            }
            seen.add(skill?.skill_id);

            if (!optionLabel(SKILL_LEVEL_OPTIONS, skill?.required_level)) {
                add(`${prefix}.required_level`, 'ระดับทักษะต้องอยู่ระหว่าง 1 ถึง 5');
            }

            if (typeof skill?.is_required !== 'boolean') {
                add(`${prefix}.is_required`, 'กรุณาระบุว่าเป็นทักษะจำเป็นหรือไม่');
            }
        });
    }

    if (Object.keys(errors).length > 0) {
        throw mockValidationError(errors);
    }
}

/** เติมข้อมูลจาก payload ลงในประกาศ (ใช้ทั้งสร้างและแก้ไข) */
function applyPayload(posting, payload) {
    const role = findApprovedJobRole(payload.job_role_id);
    const skills = payload.skills ?? [];

    Object.assign(posting, {
        title: payload.title.trim(),
        description: payload.description,
        job_role: {
            id: role.id,
            name: role.name,
            slug: role.slug,
            category_name: role.category.name,
            is_available: true,
        },
        employment_type: {
            value: payload.employment_type,
            label: optionLabel(EMPLOYMENT_TYPE_OPTIONS, payload.employment_type),
        },
        work_mode: {
            value: payload.work_mode,
            label: optionLabel(WORK_MODE_OPTIONS, payload.work_mode),
        },
        location: payload.location?.trim() || null,
        salary_min: payload.salary_min ?? null,
        salary_max: payload.salary_max ?? null,
        positions: payload.positions,
        expires_at: payload.expires_at ? `${payload.expires_at}T23:59:59+07:00` : null,
        skills: skills.map(buildSkill),
        skills_count: skills.length,
        updated_at: nowIso(),
    });
}

// ===================== Mock handlers =====================

async function mockList({ status, q, page = 1, per_page = 15 } = {}) {
    await wait();

    const postings = loadStore().postings;
    const keyword = q?.trim().toLowerCase() ?? '';
    const perPage = Math.min(Math.max(Number(per_page) || 15, 1), 50);

    const filtered = postings
        .filter((posting) => !status || posting.status.value === status)
        .filter((posting) => !keyword || posting.title.toLowerCase().includes(keyword))
        // เรียงแบบเดียวกับ BE: updated_at ล่าสุดก่อน แล้วตาม id มากไปน้อย
        .sort((a, b) => Date.parse(b.updated_at) - Date.parse(a.updated_at) || b.id - a.id);

    const lastPage = Math.max(Math.ceil(filtered.length / perPage), 1);
    const currentPage = Math.min(Math.max(Number(page) || 1, 1), lastPage);
    const pageItems = filtered.slice((currentPage - 1) * perPage, currentPage * perPage);

    // status_counts นับจากทั้งบริษัท ไม่ขึ้นกับตัวกรอง status / q (สัญญาข้อ 1)
    const statusCounts = { all: postings.length };
    JOB_POSTING_STATUS_OPTIONS.forEach(({ value }) => {
        statusCounts[value] = postings.filter((posting) => posting.status.value === value).length;
    });

    const origin = globalThis.location?.origin ?? 'http://localhost:8000';
    const pageUrl = (number) => {
        const url = new URL(BASE_PATH, origin);
        Object.entries({ status, q, per_page })
            .filter(([, value]) => value !== undefined && value !== null && value !== '')
            .forEach(([key, value]) => url.searchParams.set(key, String(value)));
        url.searchParams.set('page', String(number));

        return url.toString();
    };

    return {
        data: pageItems.map(toSummary),
        meta: {
            current_page: currentPage,
            per_page: perPage,
            total: filtered.length,
            last_page: lastPage,
            status_counts: statusCounts,
        },
        links: {
            first: pageUrl(1),
            last: pageUrl(lastPage),
            prev: currentPage > 1 ? pageUrl(currentPage - 1) : null,
            next: currentPage < lastPage ? pageUrl(currentPage + 1) : null,
        },
    };
}

async function mockGet(id) {
    await wait(400);

    return { data: withComputed(findPostingOrFail(id)) };
}

async function mockCreate(payload) {
    await wait();

    assertCanModify(payload.action);
    validatePayload(payload);

    const state = loadStore();
    const now = nowIso();
    const isSubmit = payload.action === 'submit';
    const posting = {
        id: Math.max(0, ...state.postings.map((item) => item.id)) + 1,
        status: statusObject(isSubmit ? 'pending' : 'draft'),
        rejection_reason: null,
        submitted_at: isSubmit ? now : null,
        approved_at: null,
        closed_at: null,
        created_at: now,
    };
    applyPayload(posting, payload);

    state.postings.push(posting);
    saveStore();

    return {
        data: withComputed(posting),
        message: isSubmit
            ? 'สร้างและส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว'
            : 'บันทึกฉบับร่างประกาศงานเรียบร้อยแล้ว',
    };
}

async function mockUpdate(id, payload) {
    await wait();

    const posting = findPostingOrFail(id);
    assertCanModify(payload.action);

    if (posting.status.value === 'closed') {
        throw mockError(409, 'CONFLICT', 'ประกาศงานนี้ปิดรับสมัครแล้ว ไม่สามารถแก้ไขได้');
    }

    validatePayload(payload, { existing: posting });

    const previousStatus = posting.status.value;
    const isSubmit = payload.action === 'submit';
    applyPayload(posting, payload);

    // จัดการ Metadata ตาม State Transition Table ในสัญญา
    posting.status = statusObject(isSubmit ? 'pending' : 'draft');
    posting.submitted_at = isSubmit ? nowIso() : null;
    posting.approved_at = null;
    if (isSubmit || !['draft', 'rejected'].includes(previousStatus)) {
        posting.rejection_reason = null;
    }
    saveStore();

    let message = isSubmit
        ? 'อัปเดตและส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว'
        : 'บันทึกการแก้ไขฉบับร่างเรียบร้อยแล้ว';
    if (previousStatus === 'approved') {
        message = isSubmit
            ? 'อัปเดตประกาศงานเรียบร้อยแล้ว ประกาศถูกนำกลับเข้าคิวรอผู้ดูแลระบบตรวจสอบใหม่'
            : 'บันทึกเป็นฉบับร่างเรียบร้อยแล้ว ประกาศถูกซ่อนจากหน้าเว็บไซต์ชั่วคราว';
    }

    return { data: withComputed(posting), message };
}

async function mockSubmit(id) {
    await wait();

    const posting = findPostingOrFail(id);

    if (mockCompanyStatus() !== 'approved') {
        throw mockError(
            403,
            'FORBIDDEN',
            'บริษัทของคุณยังไม่ได้รับการอนุมัติจากผู้ดูแลระบบ จึงไม่สามารถส่งประกาศงานได้'
        );
    }

    if (!['draft', 'rejected'].includes(posting.status.value)) {
        throw mockError(409, 'CONFLICT', 'ส่งขออนุมัติได้เฉพาะประกาศที่เป็นฉบับร่างหรือไม่อนุมัติเท่านั้น');
    }

    // ตรวจความครบถ้วนของฉบับร่างแบบเดียวกับ action = submit
    validatePayload(
        {
            action: 'submit',
            title: posting.title,
            job_role_id: posting.job_role.is_available ? posting.job_role.id : null,
            description: posting.description,
            employment_type: posting.employment_type.value,
            work_mode: posting.work_mode.value,
            location: posting.location,
            salary_min: posting.salary_min,
            salary_max: posting.salary_max,
            positions: posting.positions,
            expires_at: posting.expires_at?.slice(0, 10) ?? null,
            skills: posting.skills.map(({ skill_id, required_level, is_required }) => ({
                skill_id,
                required_level: required_level.value,
                is_required,
            })),
        },
        { existing: posting }
    );

    Object.assign(posting, {
        status: statusObject('pending'),
        submitted_at: nowIso(),
        rejection_reason: null,
        updated_at: nowIso(),
    });
    saveStore();

    return { data: withComputed(posting), message: 'ส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว' };
}

async function mockWithdraw(id) {
    await wait();

    const posting = findPostingOrFail(id);

    if (mockCompanyStatus() === 'rejected') {
        throw mockError(403, 'FORBIDDEN', 'บริษัทของคุณไม่ผ่านการอนุมัติ จึงไม่สามารถเปลี่ยนสถานะประกาศงานได้');
    }

    if (posting.status.value !== 'pending') {
        throw mockError(409, 'CONFLICT', 'ประกาศงานนี้ไม่ได้อยู่ในสถานะรอตรวจสอบแล้ว');
    }

    Object.assign(posting, {
        status: statusObject('draft'),
        submitted_at: null,
        updated_at: nowIso(),
    });
    saveStore();

    return { data: withComputed(posting), message: 'ดึงประกาศงานกลับมาเป็นฉบับร่างเรียบร้อยแล้ว' };
}

async function mockClose(id) {
    await wait();

    const posting = findPostingOrFail(id);

    if (mockCompanyStatus() !== 'approved') {
        throw mockError(403, 'FORBIDDEN', 'บริษัทของคุณยังไม่ได้รับการอนุมัติ จึงไม่สามารถปิดรับสมัครได้');
    }

    if (posting.status.value !== 'approved') {
        throw mockError(409, 'CONFLICT', 'ปิดรับสมัครได้เฉพาะประกาศที่เผยแพร่อยู่เท่านั้น');
    }

    const now = nowIso();
    Object.assign(posting, { status: statusObject('closed'), closed_at: now, updated_at: now });
    saveStore();

    return { data: withComputed(posting), message: 'ปิดรับสมัครประกาศงานเรียบร้อยแล้ว' };
}

async function mockDelete(id) {
    await wait();

    const posting = findPostingOrFail(id);
    const state = loadStore();
    state.postings = state.postings.filter((item) => item.id !== posting.id);
    saveStore();

    return { data: null, message: 'ลบประกาศงานเรียบร้อยแล้ว' };
}
