import { ApiError } from '../api/client.js';
import {
    createEmployerJobPosting,
    getEmployerJobPosting,
    updateEmployerJobPosting,
} from '../api/endpoints/employerJobPostings.js';
import { fetchPublicJobRoles } from '../api/endpoints/jobRoles.js';
import { fetchPublicSkills } from '../api/endpoints/skills.js';
import { setFlash } from '../utils/flash.js';
import { firstErrors, focusFirstError } from '../utils/form.js';
import {
    EMPLOYMENT_TYPE_OPTIONS,
    SKILL_LEVEL_OPTIONS,
    WORK_MODE_OPTIONS,
    formatSalary,
    toDateInputValue,
} from '../utils/jobPosting.js';

export const MAX_SKILLS = 15;
export const DESCRIPTION_MAX_LENGTH = 10000;
const DEFAULT_SKILL_LEVEL = 3;

/** ลำดับช่องในฟอร์ม (id ของ element = ชื่อฟิลด์) ใช้เลือกช่องแรกที่ผิดเพื่อโฟกัส */
const BASE_FIELD_ORDER = [
    'title',
    'job_role_id',
    'employment_type',
    'work_mode',
    'positions',
    'description',
    'salary_min',
    'salary_max',
    'location',
    'expires_at',
    'skills',
];

/** ฟิลด์ข้อความ/ตัวเลือกของฟอร์ม (ค่าเป็น string ตามที่ x-model ใช้ แล้วแปลงชนิดตอนสร้าง payload) */
function emptyForm() {
    return {
        title: '',
        job_role_id: '',
        employment_type: '',
        work_mode: '',
        positions: '1',
        description: '',
        salary_min: '',
        salary_max: '',
        location: '',
        expires_at: '',
    };
}

/** '' / null → null, ตัวเลข → Number (ทศนิยมหรือข้อความผิดรูปแบบส่งต่อให้ BE ตอบ 422 ตามกฎเดียวกัน) */
function toNumberOrNull(value) {
    if (value === null || value === undefined || String(value).trim() === '') {
        return null;
    }

    const number = Number(value);

    return Number.isFinite(number) ? number : String(value).trim();
}

function toInputString(value) {
    return value === null || value === undefined ? '' : String(value);
}

/**
 * ฟอร์มสร้าง / แก้ไข / คัดลอกประกาศงาน (docs/fe/employer-job-postings.md ข้อ 5.3)
 *
 * @param {{
 *   mode: 'create' | 'edit',
 *   postingId?: number | null,  โหมด edit
 *   listUrl: string,
 *   createUrl: string,
 * }} options โหมดคัดลอกอ่านจาก ?from={id} ของหน้า create
 */
export function employerJobPostingForm({ mode, postingId = null, listUrl, createUrl }) {
    return {
        mode,
        postingId,
        fromId: null,

        state: 'loading', // 'loading' | 'ready' | 'error'
        errorMessage: '',
        errorStatus: null,

        // ข้อมูลอ้างอิง
        jobRoles: [],
        skillsCatalog: [],
        original: null, // ประกาศเดิม (โหมด edit) — ใช้ดูสถานะ / เหตุผลที่ไม่อนุมัติ
        unavailableJobRole: null, // ตำแหน่งงานเดิมที่ถูกปิดใช้ (โหมด edit) — แสดงเป็นตัวเลือกพร้อมป้ายเตือน

        form: emptyForm(),
        selectedSkills: [],
        errors: {},

        skillSearch: '',
        skillCategory: '',

        saving: null, // null | 'save_draft' | 'submit'
        pendingAction: null, // action ที่รอยืนยันใน Modal (แก้ไขประกาศที่เผยแพร่อยู่)
        isDirty: false,

        // ตัวเลือกคงที่ + helper สำหรับ template
        employmentTypeOptions: EMPLOYMENT_TYPE_OPTIONS,
        workModeOptions: WORK_MODE_OPTIONS,
        skillLevelOptions: SKILL_LEVEL_OPTIONS,
        maxSkills: MAX_SKILLS,
        descriptionMaxLength: DESCRIPTION_MAX_LENGTH,

        init() {
            if (this.mode === 'create') {
                const from = Number.parseInt(
                    new URLSearchParams(window.location.search).get('from') ?? '',
                    10
                );
                this.fromId = Number.isInteger(from) && from > 0 ? from : null;
            }

            // เตือนก่อนออกจากหน้าเมื่อยังมีการแก้ไขที่ไม่ได้บันทึก
            window.addEventListener('beforeunload', (event) => {
                if (this.isDirty) {
                    event.preventDefault();
                    event.returnValue = '';
                }
            });

            this.load();
        },

        // ---------------- สถานะหน้า / สิทธิ์ ----------------

        get isCopyMode() {
            return this.mode === 'create' && this.fromId !== null;
        },

        get companyStatus() {
            return this.$store.auth.user?.company?.status?.value ?? null;
        },

        /** รอทั้งข้อมูลฟอร์มและข้อมูลผู้ใช้ (สถานะบริษัท) ก่อนตัดสินว่าจะแสดงฟอร์มหรือบล็อก */
        get pageState() {
            if (this.state !== 'ready') {
                return this.state;
            }

            return this.$store.auth.loaded ? 'ready' : 'loading';
        },

        /** เหตุผลที่ไม่ให้กรอกฟอร์ม: บริษัทไม่ผ่านการอนุมัติ หรือประกาศปิดรับสมัครแล้ว */
        get blockedReason() {
            if (this.companyStatus === 'rejected') {
                return 'company_rejected';
            }

            if (this.mode === 'edit' && this.original?.status?.value === 'closed') {
                return 'closed';
            }

            return null;
        },

        get canSubmit() {
            return this.companyStatus === 'approved';
        },

        get isEditingApproved() {
            return this.mode === 'edit' && this.original?.status?.value === 'approved';
        },

        /** ผูกกับ input/change ของ <form> — ไม่นับช่องค้นหา/ตัวกรองทักษะ (data-dirty-ignore) */
        markDirty(event) {
            if (this.state === 'ready' && !event?.target?.closest?.('[data-dirty-ignore]')) {
                this.isDirty = true;
            }
        },

        copyFromUrl() {
            return `${createUrl}?from=${encodeURIComponent(this.postingId)}`;
        },

        get blankCreateUrl() {
            return createUrl;
        },

        get listUrl() {
            return listUrl;
        },

        // ---------------- Section 1–2 ----------------

        /** ตำแหน่งงานจัดกลุ่มตามสายงาน (category.name) สำหรับ <optgroup> */
        get jobRoleGroups() {
            const groups = new Map();
            this.jobRoles.forEach((role) => {
                const label = role.category?.name ?? 'อื่น ๆ';
                if (!groups.has(label)) {
                    groups.set(label, []);
                }
                groups.get(label).push(role);
            });

            return [...groups].map(([label, roles]) => ({
                label,
                roles: [...roles].sort((a, b) => a.name.localeCompare(b.name, 'th')),
            }));
        },

        get isUnavailableJobRoleSelected() {
            return (
                this.unavailableJobRole !== null &&
                this.form.job_role_id === String(this.unavailableJobRole.id)
            );
        },

        get descriptionLength() {
            return this.form.description.length;
        },

        get salaryPreview() {
            return formatSalary(this.form.salary_min, this.form.salary_max);
        },

        // ---------------- Section 3: Skill Picker ----------------

        /** หมวดหมู่ทักษะจากข้อมูล API เรียงตาม sort_order */
        get skillCategories() {
            const categories = new Map();
            this.skillsCatalog.forEach((skill) => {
                if (skill.category && !categories.has(skill.category.slug)) {
                    categories.set(skill.category.slug, skill.category);
                }
            });

            return [...categories.values()].sort(
                (a, b) => (a.sort_order ?? 0) - (b.sort_order ?? 0)
            );
        },

        get filteredSkills() {
            const keyword = this.skillSearch.trim().toLowerCase();

            return this.skillsCatalog.filter(
                (skill) =>
                    (!this.skillCategory || skill.category?.slug === this.skillCategory) &&
                    (!keyword ||
                        skill.name.toLowerCase().includes(keyword) ||
                        (skill.description ?? '').toLowerCase().includes(keyword))
            );
        },

        get isSkillLimitReached() {
            return this.selectedSkills.length >= MAX_SKILLS;
        },

        get requiredSkillCount() {
            return this.selectedSkills.filter((item) => item.is_required).length;
        },

        get unavailableSkillCount() {
            return this.selectedSkills.filter((item) => !item.is_available).length;
        },

        isSkillSelected(skillId) {
            return this.selectedSkills.some((item) => item.skill_id === skillId);
        },

        addSkill(skill) {
            if (this.isSkillSelected(skill.id) || this.isSkillLimitReached) {
                return;
            }

            this.selectedSkills.push({
                skill_id: skill.id,
                name: skill.name,
                category_name: skill.category?.name ?? '',
                level_descriptions: skill.level_descriptions ?? null,
                required_level: DEFAULT_SKILL_LEVEL,
                is_required: true,
                is_available: true,
            });
            this.clearSkillErrors();
            this.isDirty = true;
        },

        removeSkill(index) {
            this.selectedSkills.splice(index, 1);
            // ลำดับแถวเปลี่ยน → ล้าง Error ระดับแถวทั้งหมดเพื่อไม่ให้ข้อความไปติดผิดแถว
            this.clearSkillErrors();
            this.isDirty = true;
        },

        setSkillLevel(index, level) {
            this.selectedSkills[index].required_level = level;
            delete this.errors[`skills.${index}.required_level`];
            this.isDirty = true;
        },

        setSkillRequired(index, isRequired) {
            this.selectedSkills[index].is_required = isRequired;
            delete this.errors[`skills.${index}.is_required`];
            delete this.errors.skills;
            this.isDirty = true;
        },

        /** คำอธิบายระดับที่เลือกของทักษะนั้น (level_descriptions จาก /public/skills) */
        levelDescription(item) {
            return item.level_descriptions?.[String(item.required_level)] ?? '';
        },

        levelLabel(level) {
            return SKILL_LEVEL_OPTIONS.find((option) => option.value === level)?.label ?? '';
        },

        /** ข้อความ Error ทั้งหมดของแถวทักษะ (skills.{index}.*) */
        skillRowErrors(index) {
            const prefix = `skills.${index}`;

            return Object.entries(this.errors)
                .filter(
                    ([key, message]) => message && (key === prefix || key.startsWith(`${prefix}.`))
                )
                .map(([, message]) => message);
        },

        clearSkillErrors() {
            Object.keys(this.errors)
                .filter((key) => key === 'skills' || key.startsWith('skills.'))
                .forEach((key) => delete this.errors[key]);
        },

        // ---------------- โหลดข้อมูล ----------------

        async load() {
            this.state = 'loading';
            this.errorStatus = null;

            const sourceId = this.mode === 'edit' ? this.postingId : this.fromId;

            try {
                // Master Data + ประกาศต้นทาง (edit / คัดลอก) โหลดขนานกัน
                const [rolesResponse, skillsResponse, postingResponse] = await Promise.all([
                    fetchPublicJobRoles(),
                    fetchPublicSkills(),
                    sourceId ? getEmployerJobPosting(sourceId) : Promise.resolve(null),
                ]);

                this.jobRoles = rolesResponse.data ?? [];
                this.skillsCatalog = skillsResponse.data ?? [];
                this.form = emptyForm();
                this.selectedSkills = [];
                this.errors = {};
                this.unavailableJobRole = null;

                if (postingResponse) {
                    this.fillFromPosting(postingResponse.data);
                }

                this.isDirty = false;
                this.state = 'ready';
            } catch (error) {
                this.errorStatus = error?.status ?? null;
                this.errorMessage =
                    error?.status === 404
                        ? this.isCopyMode
                            ? 'ไม่พบประกาศงานต้นฉบับที่ต้องการคัดลอก'
                            : 'ไม่พบประกาศงานนี้ หรือประกาศถูกลบไปแล้ว'
                        : (error?.message ?? 'ไม่สามารถโหลดข้อมูลฟอร์มได้');
                this.state = 'error';
            }
        },

        /** เติมข้อมูลจากประกาศเดิม (โหมด edit) หรือประกาศต้นฉบับ (โหมดคัดลอก) */
        fillFromPosting(posting) {
            const isCopy = this.mode === 'create';
            const catalogById = new Map(this.skillsCatalog.map((skill) => [skill.id, skill]));
            const removed = [];

            if (!isCopy) {
                this.original = posting;
            }

            // ตำแหน่งงาน
            let jobRoleId = toInputString(posting.job_role?.id);
            if (posting.job_role && posting.job_role.is_available === false) {
                if (isCopy) {
                    removed.push(`ตำแหน่งงาน "${posting.job_role.name}"`);
                    jobRoleId = '';
                } else {
                    this.unavailableJobRole = posting.job_role;
                }
            }

            this.form = {
                title: posting.title ?? '',
                job_role_id: jobRoleId,
                employment_type: posting.employment_type?.value ?? '',
                work_mode: posting.work_mode?.value ?? '',
                positions: toInputString(posting.positions ?? 1),
                description: posting.description ?? '',
                salary_min: toInputString(posting.salary_min),
                salary_max: toInputString(posting.salary_max),
                location: posting.location ?? '',
                // โหมดคัดลอก: ล้างวันหมดเขตเสมอ ให้ผู้ใช้กำหนดใหม่
                expires_at: isCopy ? '' : toDateInputValue(posting.expires_at),
            };

            // ทักษะ (รวม level_descriptions จาก Master Data ตาม skill_id)
            const skills = [];
            (posting.skills ?? []).forEach((skill) => {
                const isAvailable = skill.is_available !== false;
                if (isCopy && !isAvailable) {
                    removed.push(`ทักษะ "${skill.name}"`);
                    return;
                }

                skills.push({
                    skill_id: skill.skill_id,
                    name: skill.name,
                    category_name: skill.category_name ?? '',
                    level_descriptions: catalogById.get(skill.skill_id)?.level_descriptions ?? null,
                    required_level: skill.required_level?.value ?? DEFAULT_SKILL_LEVEL,
                    is_required: skill.is_required !== false,
                    is_available: isAvailable,
                });
            });
            this.selectedSkills = skills.slice(0, MAX_SKILLS);

            if (removed.length > 0) {
                this.$store.toast.show({
                    variant: 'warning',
                    message: `นำ ${removed.join(', ')} ออกจากประกาศที่คัดลอก เนื่องจากถูกปิดใช้งานแล้ว`,
                });
            }
        },

        // ---------------- บันทึก ----------------

        buildPayload(action) {
            return {
                action,
                title: this.form.title.trim(),
                job_role_id: toNumberOrNull(this.form.job_role_id),
                description: this.form.description,
                employment_type: this.form.employment_type || null,
                work_mode: this.form.work_mode || null,
                positions: toNumberOrNull(this.form.positions),
                location: this.form.location.trim() || null,
                salary_min: toNumberOrNull(this.form.salary_min),
                salary_max: toNumberOrNull(this.form.salary_max),
                expires_at: this.form.expires_at || null,
                skills: this.selectedSkills.map((item) => ({
                    skill_id: item.skill_id,
                    required_level: item.required_level,
                    is_required: item.is_required,
                })),
            };
        },

        /** ปุ่มบันทึก/ส่ง: ถ้าแก้ไขประกาศที่เผยแพร่อยู่ ต้องยืนยันผ่าน Modal ก่อน */
        requestSave(action) {
            if (this.saving || (action === 'submit' && !this.canSubmit)) {
                return;
            }

            if (this.isEditingApproved) {
                this.pendingAction = action;
                this.$refs.approvedConfirmDialog?.showModal();

                return;
            }

            this.save(action);
        },

        confirmApprovedSave() {
            const action = this.pendingAction;
            this.$refs.approvedConfirmDialog?.close();
            this.pendingAction = null;

            if (action) {
                this.save(action);
            }
        },

        async save(action) {
            if (this.saving) {
                return;
            }

            this.saving = action;
            this.errors = {};

            try {
                const payload = this.buildPayload(action);
                const response =
                    this.mode === 'edit'
                        ? await updateEmployerJobPosting(this.postingId, payload)
                        : await createEmployerJobPosting(payload);

                this.isDirty = false;
                setFlash({ message: response.message, variant: 'success' });
                window.location.assign(listUrl);
                // คง saving ไว้ระหว่างเปลี่ยนหน้า เพื่อไม่ให้กดซ้ำ
            } catch (error) {
                this.saving = null;
                this.handleSaveError(error);
            }
        },

        handleSaveError(error) {
            if (error instanceof ApiError && error.status === 422) {
                this.errors = firstErrors(error.errors);
                this.$store.toast.show({
                    variant: 'danger',
                    message: 'บันทึกไม่สำเร็จ กรุณาตรวจสอบข้อมูลที่ไฮไลต์ไว้',
                });
                this.$nextTick(() => this.focusFirstInvalidField());

                return;
            }

            this.$store.toast.show({
                variant: 'danger',
                message: error?.message ?? 'ไม่สามารถบันทึกประกาศงานได้ กรุณาลองใหม่อีกครั้ง',
            });

            // 409 = ประกาศถูกเปลี่ยนสถานะไปแล้ว (เช่น ปิดรับสมัคร) → โหลดข้อมูลล่าสุดเพื่อให้หน้าบล็อกตามสถานะจริง
            if (this.mode === 'edit' && error?.status === 409) {
                this.load();
            }
        },

        focusFirstInvalidField() {
            const skillFields = this.selectedSkills.flatMap((_, index) => [
                `skills.${index}`,
                `skills.${index}.skill_id`,
                `skills.${index}.required_level`,
                `skills.${index}.is_required`,
            ]);
            const order = [...BASE_FIELD_ORDER, ...skillFields];
            const firstKey = order.find((key) => this.errors[key]);
            // Error ระดับแถวที่ไม่มีช่องเฉพาะ (skills.N / skills.N.skill_id) → โฟกัสที่แถวนั้น
            const rowMatch = firstKey?.match(/^skills\.(\d+)(?:\.skill_id)?$/);

            focusFirstError(
                rowMatch ? { [`skill-row-${rowMatch[1]}`]: true } : this.errors,
                rowMatch ? [`skill-row-${rowMatch[1]}`] : order
            );
        },
    };
}
