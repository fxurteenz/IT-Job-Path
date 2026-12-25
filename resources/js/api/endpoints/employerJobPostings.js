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
 *
 * ============================== Mock mode (VITE_USE_MOCKS=true) ==============================
 * - ข้อมูลถูกเก็บใน sessionStorage: สร้าง/แก้ไข/เผยแพร่/ปิดรับสมัคร/ลบ แล้วเปลี่ยนหน้าข้อมูลยังอยู่
 *   ล้างกลับเป็นค่าเริ่มต้นด้วย ?mock_reset=1 บน URL
 * - สถานะบริษัท: ?mock_company_status=approved|rejected (ค่าเริ่มต้น approved — ดู mockUtils.js)
 * - เผยแพร่ทันที (Post-Moderation): action="submit" และ POST /{id}/submit เปลี่ยนเป็น approved ทันที
 * - รองรับ Combobox ทั้งเลือก id ที่มีอยู่ (ชื่อกลาง/คำพ้อง) และพิมพ์คำใหม่ (job_role_name / skill_name)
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
    return apiClient.post(BASE_PATH, payload, {
        redirectOn401: true,
        mock: () => mockCreate(payload),
    });
}

/** @returns {Promise<{ data: object, message: string }>} */
export function updateEmployerJobPosting(id, payload) {
    return apiClient.put(`${BASE_PATH}/${encodeURIComponent(id)}`, payload, {
        redirectOn401: true,
        mock: () => mockUpdate(id, payload),
    });
}

/** ปุ่มลัด: เผยแพร่ประกาศงานทันที (draft / rejected → approved) */
export function submitEmployerJobPosting(id) {
    return apiClient.post(`${BASE_PATH}/${encodeURIComponent(id)}/submit`, undefined, {
        redirectOn401: true,
        mock: () => mockSubmit(id),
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

const STORE_KEY = 'itjobpath:mock:employer-job-postings:v2';

/** ทักษะที่ถูก Admin ปฏิเสธหรือปิดใช้งานแล้ว (is_available: false / พิมพ์ซ้ำติด 422) */
const UNAVAILABLE_SKILLS = {
    99: {
        id: 99,
        name: 'jQuery และ DOM Scripting',
        slug: 'jquery-dom-scripting',
        category_name: 'การพัฒนาซอฟต์แวร์และระบบ',
    },
};

const UNAVAILABLE_JOB_ROLES = {};

/** คำใหม่ตั้งต้นที่อยู่ในคิว pending ฝั่ง Admin (ใช้ในประกาศ #101) */
const SEED_CUSTOM_SKILLS = [
    {
        id: 105,
        name: 'Laravel 13',
        slug: 'skill-01jfw9k2x',
    },
];

const SEED_CUSTOM_JOB_ROLES = [];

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

function createSeedStore() {
    const customSkills = structuredClone(SEED_CUSTOM_SKILLS);
    const customJobRoles = structuredClone(SEED_CUSTOM_JOB_ROLES);

    const postings = listMock.data.map((summary) => {
        if (summary.id === detailMock.data.id) {
            return structuredClone(detailMock.data);
        }

        const seed = SEED_DETAILS[summary.id] ?? { description: summary.title, skills: [] };

        return {
            ...structuredClone(summary),
            description: seed.description,
            skills: seed.skills.map((item) => buildSkillFromSeed(item, customSkills)),
        };
    });

    return { postings, customSkills, customJobRoles };
}

function loadStore() {
    if (store) {
        return store;
    }

    const reset = new URLSearchParams(globalThis.location?.search ?? '').has('mock_reset');

    try {
        const saved = reset ? null : sessionStorage.getItem(STORE_KEY);
        store = saved ? JSON.parse(saved) : createSeedStore();
    } catch {
        store = createSeedStore();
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

// ===================== Mock: ตัวช่วยจับคู่รายการกลาง / คำพ้อง / คำใหม่ =====================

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

/**
 * ค้นหา Skill จาก Catalog (ทั้งรายการกลางและคำพ้อง) + รายการคำใหม่ใน store
 */
function lookupSkillById(skillId, customSkills = loadStore().customSkills) {
    for (const canonical of skillsMock.data) {
        if (canonical.id === skillId) {
            return {
                skill_id: canonical.id,
                canonical_key: canonical.id,
                name: canonical.name,
                canonical_name: canonical.name,
                slug: canonical.slug,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }

        const kw = (canonical.keywords ?? []).find((item) => item.id === skillId);
        if (kw) {
            return {
                skill_id: kw.id,
                canonical_key: canonical.id,
                name: kw.name,
                canonical_name: canonical.name,
                slug: `skill-${kw.id}`,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }
    }

    const custom = customSkills.find((item) => item.id === skillId);
    if (custom) {
        return {
            skill_id: custom.id,
            canonical_key: custom.id,
            name: custom.name,
            canonical_name: null,
            slug: custom.slug,
            category_name: null,
            is_mapped: false,
            is_available: true,
        };
    }

    const unavailable = UNAVAILABLE_SKILLS[skillId];
    if (unavailable) {
        return {
            skill_id: unavailable.id,
            canonical_key: unavailable.id,
            name: unavailable.name,
            canonical_name: null,
            slug: unavailable.slug,
            category_name: unavailable.category_name,
            is_mapped: false,
            is_available: false,
        };
    }

    return null;
}

function lookupSkillByName(rawName, customSkills = loadStore().customSkills) {
    const trimmed = String(rawName ?? '').trim();
    const lower = trimmed.toLowerCase();

    const unavailable = Object.values(UNAVAILABLE_SKILLS).find(
        (item) => item.name.toLowerCase() === lower
    );
    if (unavailable) {
        return { unavailable: true, rawName: trimmed };
    }

    for (const canonical of skillsMock.data) {
        if (canonical.name.toLowerCase() === lower) {
            return {
                skill_id: canonical.id,
                canonical_key: canonical.id,
                name: trimmed,
                canonical_name: canonical.name,
                slug: canonical.slug,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }

        const kw = (canonical.keywords ?? []).find((item) => item.name.toLowerCase() === lower);
        if (kw) {
            return {
                skill_id: kw.id,
                canonical_key: canonical.id,
                name: trimmed,
                canonical_name: canonical.name,
                slug: `skill-${kw.id}`,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }
    }

    const existingCustom = customSkills.find((item) => item.name.toLowerCase() === lower);
    if (existingCustom) {
        return {
            skill_id: existingCustom.id,
            canonical_key: existingCustom.id,
            name: trimmed,
            canonical_name: null,
            slug: existingCustom.slug,
            category_name: null,
            is_mapped: false,
            is_available: true,
        };
    }

    return { isNew: true, rawName: trimmed };
}

function lookupJobRoleById(jobRoleId, customJobRoles = loadStore().customJobRoles) {
    for (const canonical of jobRolesMock.list.data) {
        if (canonical.id === jobRoleId) {
            return {
                id: canonical.id,
                name: canonical.name,
                canonical_name: canonical.name,
                slug: canonical.slug,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }

        const kw = (canonical.keywords ?? []).find((item) => item.id === jobRoleId);
        if (kw) {
            return {
                id: kw.id,
                name: kw.name,
                canonical_name: canonical.name,
                slug: `job-role-${kw.id}`,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }
    }

    const custom = customJobRoles.find((item) => item.id === jobRoleId);
    if (custom) {
        return {
            id: custom.id,
            name: custom.name,
            canonical_name: null,
            slug: custom.slug,
            category_name: null,
            is_mapped: false,
            is_available: true,
        };
    }

    const unavailable = UNAVAILABLE_JOB_ROLES[jobRoleId];
    if (unavailable) {
        return {
            id: unavailable.id,
            name: unavailable.name,
            canonical_name: null,
            slug: unavailable.slug,
            category_name: unavailable.category_name,
            is_mapped: false,
            is_available: false,
        };
    }

    return null;
}

function lookupJobRoleByName(rawName, customJobRoles = loadStore().customJobRoles) {
    const trimmed = String(rawName ?? '').trim();
    const lower = trimmed.toLowerCase();

    const unavailable = Object.values(UNAVAILABLE_JOB_ROLES).find(
        (item) => item.name.toLowerCase() === lower
    );
    if (unavailable) {
        return { unavailable: true, rawName: trimmed };
    }

    for (const canonical of jobRolesMock.list.data) {
        if (canonical.name.toLowerCase() === lower) {
            return {
                id: canonical.id,
                name: trimmed,
                canonical_name: canonical.name,
                slug: canonical.slug,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }

        const kw = (canonical.keywords ?? []).find((item) => item.name.toLowerCase() === lower);
        if (kw) {
            return {
                id: kw.id,
                name: trimmed,
                canonical_name: canonical.name,
                slug: `job-role-${kw.id}`,
                category_name: canonical.category?.name ?? null,
                is_mapped: true,
                is_available: true,
            };
        }
    }

    const existingCustom = customJobRoles.find((item) => item.name.toLowerCase() === lower);
    if (existingCustom) {
        return {
            id: existingCustom.id,
            name: trimmed,
            canonical_name: null,
            slug: existingCustom.slug,
            category_name: null,
            is_mapped: false,
            is_available: true,
        };
    }

    return { isNew: true, rawName: trimmed };
}

function buildSkillFromSeed({ skill_id, required_level, is_required }, customSkills) {
    const info = lookupSkillById(skill_id, customSkills);

    return {
        skill_id,
        name: info?.name ?? `ทักษะ #${skill_id}`,
        canonical_name: info?.canonical_name ?? null,
        slug: info?.slug ?? `skill-${skill_id}`,
        category_name: info?.category_name ?? null,
        required_level: {
            value: required_level,
            label: optionLabel(SKILL_LEVEL_OPTIONS, required_level),
        },
        is_required,
        is_mapped: info?.is_mapped ?? false,
        is_available: info?.is_available ?? false,
    };
}

/** คำนวณ is_expired, unmapped_skills_count และ is_counted_in_stats ใหม่ทุกครั้งที่อ่าน */
function withComputed(posting) {
    const copy = structuredClone(posting);
    const skills = copy.skills ?? [];
    const unmappedSkillsCount = skills.filter(
        (item) => item.is_available !== false && item.is_mapped === false
    ).length;

    const statusEligible =
        ['approved', 'closed'].includes(copy.status?.value) && copy.approved_at !== null;
    const companyEligible = mockCompanyStatus() === 'approved';
    const roleMapped = copy.job_role?.is_available !== false && copy.job_role?.is_mapped === true;
    const allSkillsMapped =
        skills.length > 0 &&
        skills.every((item) => item.is_available !== false && item.is_mapped === true);

    return {
        ...copy,
        skills_count: skills.length,
        unmapped_skills_count: unmappedSkillsCount,
        is_counted_in_stats: statusEligible && companyEligible && roleMapped && allSkillsMapped,
        is_expired: copy.expires_at !== null && Date.parse(copy.expires_at) < Date.now(),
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

function assertCanModify() {
    if (mockCompanyStatus() === 'rejected') {
        throw mockError(
            403,
            'FORBIDDEN',
            'บริษัทของคุณถูกระงับการใช้งาน จึงไม่สามารถสร้างหรือแก้ไขประกาศงานได้'
        );
    }
}

// ===================== Mock: Validation (422) ตามตารางฟิลด์ในสัญญาข้อ 3 =====================

const STRING_LIMITS = { title: 255, location: 255, description: 10000, termName: 255 };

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

    // ตำแหน่งงาน: ต้องส่งอย่างใดอย่างหนึ่งระหว่าง job_role_id หรือ job_role_name
    const hasRoleId =
        payload.job_role_id !== null &&
        payload.job_role_id !== undefined &&
        payload.job_role_id !== '';
    const hasRoleName =
        payload.job_role_name !== null &&
        payload.job_role_name !== undefined &&
        String(payload.job_role_name).trim() !== '';

    if (hasRoleId && hasRoleName) {
        add('job_role_name', 'กรุณาระบุรหัสตำแหน่งงานหรือพิมพ์ชื่อตำแหน่งงานใหม่เพียงอย่างเดียว');
    } else if (!hasRoleId && !hasRoleName) {
        add('job_role_id', 'กรุณาเลือกหรือระบุกลุ่มตำแหน่งงาน');
    } else if (hasRoleId) {
        const roleInfo = isInt(payload.job_role_id) ? lookupJobRoleById(payload.job_role_id) : null;
        if (!roleInfo || !roleInfo.is_available) {
            add('job_role_id', 'กลุ่มตำแหน่งงานที่เลือกไม่พร้อมใช้งาน กรุณาเลือกใหม่');
        }
    } else {
        const roleName = String(payload.job_role_name).trim();
        if (roleName.length > STRING_LIMITS.termName) {
            add('job_role_name', 'ชื่อกลุ่มตำแหน่งงานต้องไม่เกิน 255 ตัวอักษร');
        } else {
            const matched = lookupJobRoleByName(roleName);
            if (matched.unavailable) {
                add(
                    'job_role_name',
                    `คำว่า '${roleName}' ไม่อนุญาตให้ใช้งานหรือถูกปิดใช้งานแล้ว กรุณาระบุคำอื่น`
                );
            }
        }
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
            add('skills', 'กรุณาเลือกทักษะที่ต้องการอย่างน้อย 1 รายการก่อนเผยแพร่ประกาศงาน');
        } else if (isSubmit && !skills.some((skill) => skill?.is_required === true)) {
            add('skills', 'กรุณากำหนดทักษะจำเป็นอย่างน้อย 1 รายการก่อนเผยแพร่ประกาศงาน');
        }

        const seenSkillIds = new Set();
        const seenNewNames = new Set();

        skills.forEach((skill, index) => {
            const prefix = `skills.${index}`;
            const hasId =
                skill?.skill_id !== null && skill?.skill_id !== undefined && skill?.skill_id !== '';
            const hasName =
                skill?.skill_name !== null &&
                skill?.skill_name !== undefined &&
                String(skill?.skill_name).trim() !== '';

            if (hasId && hasName) {
                add(`${prefix}.skill_name`, 'กรุณาระบุรหัสทักษะหรือพิมพ์ชื่อทักษะใหม่เพียงอย่างเดียว');
            } else if (!hasId && !hasName) {
                add(`${prefix}.skill_id`, 'กรุณาเลือกหรือระบุทักษะ');
            } else if (hasId) {
                const info = isInt(skill.skill_id) ? lookupSkillById(skill.skill_id) : null;
                if (!info || !info.is_available) {
                    add(`${prefix}.skill_id`, 'ทักษะนี้ถูกปิดใช้งานแล้ว กรุณานำออกจากประกาศ');
                } else if (seenSkillIds.has(info.skill_id)) {
                    add(`${prefix}.skill_id`, 'เลือกทักษะนี้ซ้ำแล้ว');
                } else {
                    seenSkillIds.add(info.skill_id);
                }
            } else {
                const rawName = String(skill.skill_name).trim();
                if (rawName.length > STRING_LIMITS.termName) {
                    add(`${prefix}.skill_name`, 'ชื่อทักษะต้องไม่เกิน 255 ตัวอักษร');
                } else {
                    const matched = lookupSkillByName(rawName);
                    if (matched.unavailable) {
                        add(
                            `${prefix}.skill_name`,
                            `คำว่า '${rawName}' ไม่อนุญาตให้ใช้งานหรือถูกปิดใช้งานแล้ว กรุณาระบุคำอื่น`
                        );
                    } else if (!matched.isNew) {
                        if (seenSkillIds.has(matched.skill_id)) {
                            add(`${prefix}.skill_name`, 'ระบุทักษะนี้ซ้ำแล้ว');
                        } else {
                            seenSkillIds.add(matched.skill_id);
                        }
                    } else {
                        const lower = rawName.toLowerCase();
                        if (seenNewNames.has(lower)) {
                            add(`${prefix}.skill_name`, 'ระบุทักษะนี้ซ้ำแล้ว');
                        } else {
                            seenNewNames.add(lower);
                        }
                    }
                }
            }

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

function nextCustomJobRoleId(state) {
    const allIds = [
        ...jobRolesMock.list.data.flatMap((r) => [r.id, ...(r.keywords ?? []).map((k) => k.id)]),
        ...state.customJobRoles.map((r) => r.id),
    ];

    return Math.max(200, ...allIds) + 1;
}

function nextCustomSkillId(state) {
    const allIds = [
        ...skillsMock.data.flatMap((s) => [s.id, ...(s.keywords ?? []).map((k) => k.id)]),
        ...state.customSkills.map((s) => s.id),
    ];

    return Math.max(200, ...allIds) + 1;
}

function resolvePayloadJobRole(state, payload) {
    if (
        payload.job_role_id !== null &&
        payload.job_role_id !== undefined &&
        payload.job_role_id !== ''
    ) {
        return lookupJobRoleById(payload.job_role_id, state.customJobRoles);
    }

    const matched = lookupJobRoleByName(payload.job_role_name, state.customJobRoles);
    if (!matched.isNew) {
        return matched;
    }

    const id = nextCustomJobRoleId(state);
    const created = {
        id,
        name: matched.rawName,
        slug: `job-role-${id}`,
    };
    state.customJobRoles.push(created);

    return {
        id: created.id,
        name: created.name,
        canonical_name: null,
        slug: created.slug,
        category_name: null,
        is_mapped: false,
        is_available: true,
    };
}

function resolvePayloadSkill(state, skillInput) {
    let info;
    if (
        skillInput.skill_id !== null &&
        skillInput.skill_id !== undefined &&
        skillInput.skill_id !== ''
    ) {
        info = lookupSkillById(skillInput.skill_id, state.customSkills);
    } else {
        const matched = lookupSkillByName(skillInput.skill_name, state.customSkills);
        if (!matched.isNew) {
            info = matched;
        } else {
            const id = nextCustomSkillId(state);
            const created = {
                id,
                name: matched.rawName,
                slug: `skill-${id}`,
            };
            state.customSkills.push(created);
            info = {
                skill_id: created.id,
                name: created.name,
                canonical_name: null,
                slug: created.slug,
                category_name: null,
                is_mapped: false,
                is_available: true,
            };
        }
    }

    return {
        skill_id: info.skill_id,
        name: info.name,
        canonical_name: info.canonical_name,
        slug: info.slug,
        category_name: info.category_name,
        required_level: {
            value: skillInput.required_level,
            label: optionLabel(SKILL_LEVEL_OPTIONS, skillInput.required_level),
        },
        is_required: skillInput.is_required,
        is_mapped: info.is_mapped,
        is_available: info.is_available,
    };
}

/** เติมข้อมูลจาก payload ลงในประกาศ (ใช้ทั้งสร้างและแก้ไข) */
function applyPayload(state, posting, payload) {
    const role = resolvePayloadJobRole(state, payload);
    const skills = (payload.skills ?? []).map((item) => resolvePayloadSkill(state, item));

    Object.assign(posting, {
        title: payload.title.trim(),
        description: payload.description,
        job_role: {
            id: role.id,
            name: role.name,
            canonical_name: role.canonical_name,
            slug: role.slug,
            category_name: role.category_name,
            is_mapped: role.is_mapped,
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
        skills,
        skills_count: skills.length,
        updated_at: nowIso(),
    });
}

// ===================== Mock handlers =====================

async function mockList({ status, q, page = 1, per_page = 15 } = {}) {
    await wait();

    if (status && !JOB_POSTING_STATUS_OPTIONS.some((opt) => opt.value === status)) {
        throw mockValidationError({ status: ['สถานะประกาศงานที่ต้องการกรองไม่ถูกต้อง'] });
    }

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

    assertCanModify();
    validatePayload(payload);

    const state = loadStore();
    const now = nowIso();
    const isSubmit = payload.action === 'submit';
    const posting = {
        id: Math.max(0, ...state.postings.map((item) => item.id)) + 1,
        status: statusObject(isSubmit ? 'approved' : 'draft'),
        rejection_reason: null,
        submitted_at: isSubmit ? now : null,
        approved_at: isSubmit ? now : null,
        closed_at: null,
        created_at: now,
    };
    applyPayload(state, posting, payload);

    state.postings.push(posting);
    saveStore();

    return {
        data: withComputed(posting),
        message: isSubmit ? 'สร้างและเผยแพร่ประกาศงานเรียบร้อยแล้ว' : 'บันทึกฉบับร่างประกาศงานเรียบร้อยแล้ว',
    };
}

async function mockUpdate(id, payload) {
    await wait();

    const posting = findPostingOrFail(id);
    assertCanModify();

    if (posting.status.value === 'closed') {
        throw mockError(409, 'CONFLICT', 'ประกาศงานนี้ปิดรับสมัครแล้ว ไม่สามารถแก้ไขได้');
    }

    validatePayload(payload, { existing: posting });

    const state = loadStore();
    const previousStatus = posting.status.value;
    const previousApprovedAt = posting.approved_at;
    const isSubmit = payload.action === 'submit';
    const now = nowIso();
    applyPayload(state, posting, payload);

    // จัดการ Metadata ตาม State Transition Table ในสัญญา (docs/api/employer-job-postings.md)
    posting.status = statusObject(isSubmit ? 'approved' : 'draft');
    posting.submitted_at = isSubmit ? now : null;
    posting.approved_at = isSubmit
        ? previousStatus === 'approved' && previousApprovedAt
            ? previousApprovedAt
            : now
        : null;
    if (isSubmit || previousStatus === 'approved') {
        posting.rejection_reason = null;
    }
    saveStore();

    return {
        data: withComputed(posting),
        message: isSubmit ? 'อัปเดตและเผยแพร่ประกาศงานเรียบร้อยแล้ว' : 'บันทึกเป็นฉบับร่างเรียบร้อยแล้ว',
    };
}

async function mockSubmit(id) {
    await wait();

    const posting = findPostingOrFail(id);
    assertCanModify();

    if (!['draft', 'rejected'].includes(posting.status.value)) {
        throw mockError(409, 'CONFLICT', 'เผยแพร่ได้เฉพาะประกาศที่เป็นฉบับร่างหรือถูกถอดถอนเท่านั้น');
    }

    // ตรวจความครบถ้วนของฉบับร่างแบบเดียวกับ action = submit
    validatePayload(
        {
            action: 'submit',
            title: posting.title,
            job_role_id: posting.job_role?.is_available !== false ? posting.job_role.id : null,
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

    const now = nowIso();
    Object.assign(posting, {
        status: statusObject('approved'),
        submitted_at: now,
        approved_at: now,
        rejection_reason: null,
        updated_at: now,
    });
    saveStore();

    return { data: withComputed(posting), message: 'เผยแพร่ประกาศงานเรียบร้อยแล้ว' };
}

async function mockClose(id) {
    await wait();

    const posting = findPostingOrFail(id);
    assertCanModify();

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
