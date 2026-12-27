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

/** ป้ายระดับความเชี่ยวชาญแบบกระชับสำหรับแสดงบนการ์ดและใน Modal เลือก/แก้ไขทักษะ */
export const SKILL_CARD_LEVELS = [
    { value: 1, shortName: 'พื้นฐาน', label: '1: พื้นฐาน' },
    { value: 2, shortName: 'พอใช้', label: '2: พอใช้' },
    { value: 3, shortName: 'ปฏิบัติงานได้', label: '3: ปฏิบัติงานได้' },
    { value: 4, shortName: 'ชำนาญ', label: '4: ชำนาญ' },
    { value: 5, shortName: 'เชี่ยวชาญ', label: '5: เชี่ยวชาญ' },
];

const DEFAULT_LEVEL_DESCRIPTIONS = {
    1: 'เข้าใจแนวคิดและหลักการพื้นฐาน สามารถปฏิบัติงานตามคำแนะนำได้',
    2: 'ปฏิบัติงานพื้นฐานตามขั้นตอนที่กำหนดได้ภายใต้การดูแลเบื้องต้น',
    3: 'ปฏิบัติงานหลักและแก้ปัญหาเฉพาะหน้าได้ด้วยตนเองอย่างครบถ้วน',
    4: 'ประยุกต์ใช้ในงานซับซ้อน วางแนวทาง และให้คำแนะนำแก่ทีมได้',
    5: 'กำหนดมาตรฐานหรือสถาปัตยกรรมระดับองค์กร และถ่ายทอดองค์ความรู้เชิงลึกได้',
};

/** ลำดับช่องในฟอร์ม ใช้เลือกช่องแรกที่ผิดเพื่อโฟกัส */
const BASE_FIELD_ORDER = [
    'title',
    'job_role_id',
    'job_role_name',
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

function emptyForm() {
    return {
        title: '',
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

/** '' / null → null, ตัวเลข → Number */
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
 * ฟอร์มสร้าง / แก้ไข / คัดลอกประกาศงาน (Post-Moderation + Combobox พิมพ์ตำแหน่งงานและทักษะใหม่)
 *
 * @param {{
 *   mode: 'create' | 'edit',
 *   postingId?: number | null,
 *   listUrl: string,
 *   createUrl: string,
 * }} options
 */
export function employerJobPostingForm({ mode, postingId = null, listUrl, createUrl }) {
    return {
        mode,
        postingId,
        fromId: null,

        state: 'loading', // 'loading' | 'ready' | 'error'
        errorMessage: '',
        errorStatus: null,

        // ข้อมูลอ้างอิงจาก Master Data
        jobRoles: [],
        skillsCatalog: [],
        original: null,

        form: emptyForm(),

        // Combobox ตำแหน่งงาน
        jobRoleSelection: null,
        jobRoleQuery: '',
        jobRoleOpen: false,
        jobRoleActiveIndex: -1,

        // รายการทักษะที่เลือก + State สำหรับ Modal เลือกทักษะ 3 ขั้นตอน และ Modal แก้ไขรายใบ
        selectedSkills: [],
        wizardStep: 1, // 1: เลือกหมวดหมู่ | 2: เลือกทักษะ | 3: กำหนดระดับความเชี่ยวชาญ
        wizardCategorySlug: '',
        wizardSearch: '',
        wizardDraftSkills: [],
        editingSkillIndex: null,
        editingSkillDraft: null,

        errors: {},

        saving: null, // null | 'save_draft' | 'submit'
        isDirty: false,

        // ตัวเลือกคงที่สำหรับ template
        employmentTypeOptions: EMPLOYMENT_TYPE_OPTIONS,
        workModeOptions: WORK_MODE_OPTIONS,
        skillLevelOptions: SKILL_LEVEL_OPTIONS,
        skillCardLevels: SKILL_CARD_LEVELS,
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

        get pageState() {
            if (this.state !== 'ready') {
                return this.state;
            }

            return this.$store.auth.loaded ? 'ready' : 'loading';
        },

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

        // ---------------- Combobox 1: ตำแหน่งงาน (Job Role) ----------------

        /** แตกตัวเลือกทั้งชื่อรายการกลางและคำพ้อง */
        get allJobRoleOptions() {
            const options = [];

            this.jobRoles.forEach((role) => {
                const categoryName = role.category?.name ?? '';
                options.push({
                    key: `role-${role.id}`,
                    id: role.id,
                    canonical_id: role.id,
                    name: role.name,
                    canonical_name: role.name,
                    display_label: role.name,
                    category_name: categoryName,
                    is_keyword: false,
                });

                (role.keywords ?? []).forEach((kw) => {
                    options.push({
                        key: `role-${kw.id}`,
                        id: kw.id,
                        canonical_id: role.id,
                        name: kw.name,
                        canonical_name: role.name,
                        display_label: `${kw.name} (จัดอยู่ในกลุ่ม ${role.name})`,
                        category_name: categoryName,
                        is_keyword: true,
                    });
                });
            });

            return options;
        },

        get filteredJobRoleOptions() {
            const q = this.jobRoleQuery.trim().toLowerCase();
            // ถ้ายังไม่ได้พิมพ์ หรือข้อความตรงกับรายการที่เลือกไว้อยู่แล้ว ให้แสดงตัวเลือกทั้งหมดเพื่อให้เปลี่ยนค่าได้ทันที
            if (!q || (this.jobRoleSelection && q === this.jobRoleSelection.name.toLowerCase())) {
                return this.allJobRoleOptions;
            }

            return this.allJobRoleOptions.filter(
                (opt) =>
                    opt.name.toLowerCase().includes(q) ||
                    opt.canonical_name.toLowerCase().includes(q) ||
                    opt.category_name.toLowerCase().includes(q)
            );
        },

        get trimmedJobRoleQuery() {
            return this.jobRoleQuery.trim();
        },

        get canCreateCustomJobRole() {
            const q = this.trimmedJobRoleQuery;
            if (!q) {
                return false;
            }

            const lower = q.toLowerCase();
            if (this.jobRoleSelection && this.jobRoleSelection.name.toLowerCase() === lower) {
                return false;
            }

            return !this.allJobRoleOptions.some((opt) => opt.name.toLowerCase() === lower);
        },

        get jobRoleTotalItems() {
            return this.filteredJobRoleOptions.length + (this.canCreateCustomJobRole ? 1 : 0);
        },

        get jobRoleActiveDescendant() {
            if (!this.jobRoleOpen || this.jobRoleActiveIndex < 0) {
                return null;
            }

            if (this.jobRoleActiveIndex < this.filteredJobRoleOptions.length) {
                return `job-role-opt-${this.jobRoleActiveIndex}`;
            }

            return this.canCreateCustomJobRole ? 'job-role-opt-custom' : null;
        },

        get jobRoleError() {
            return this.errors.job_role_id || this.errors.job_role_name || '';
        },

        get customJobRoleOptionLabel() {
            return `+ ใช้คำว่า '${this.trimmedJobRoleQuery}' (รายการใหม่)`;
        },

        get selectedJobRoleLabel() {
            if (!this.jobRoleSelection) {
                return '';
            }

            return this.jobRoleSelection.is_keyword
                ? `${this.jobRoleSelection.name} (จัดอยู่ในกลุ่ม ${this.jobRoleSelection.canonical_name})`
                : this.jobRoleSelection.name;
        },

        get isUnavailableJobRoleSelected() {
            return this.jobRoleSelection !== null && this.jobRoleSelection.is_available === false;
        },

        openJobRoleListbox() {
            this.jobRoleOpen = true;
            if (this.jobRoleActiveIndex >= this.jobRoleTotalItems) {
                this.jobRoleActiveIndex = -1;
            }
        },

        closeJobRoleListbox() {
            this.jobRoleOpen = false;
            this.jobRoleActiveIndex = -1;
            // หากมีรายการที่เลือกไว้แล้วแต่ผู้ใช้ไม่ได้กดยืนยันคำอื่น ให้คืนข้อความตามรายการที่เลือก
            if (this.jobRoleSelection) {
                this.jobRoleQuery = this.jobRoleSelection.name;
            }
        },

        onJobRoleInput() {
            this.jobRoleOpen = true;
            this.jobRoleActiveIndex = 0;
            this.clearJobRoleErrors();

            if (this.jobRoleSelection && this.jobRoleQuery.trim() !== this.jobRoleSelection.name) {
                this.jobRoleSelection = null;
            }
            this.isDirty = true;
        },

        onJobRoleKeydown(event) {
            const total = this.jobRoleTotalItems;

            if (event.key === 'ArrowDown') {
                event.preventDefault();
                this.jobRoleOpen = true;
                if (total > 0) {
                    this.jobRoleActiveIndex = (this.jobRoleActiveIndex + 1) % total;
                }
                return;
            }

            if (event.key === 'ArrowUp') {
                event.preventDefault();
                this.jobRoleOpen = true;
                if (total > 0) {
                    this.jobRoleActiveIndex =
                        this.jobRoleActiveIndex <= 0 ? total - 1 : this.jobRoleActiveIndex - 1;
                }
                return;
            }

            if (event.key === 'Escape') {
                if (this.jobRoleOpen) {
                    event.preventDefault();
                    this.closeJobRoleListbox();
                }
                return;
            }

            if (event.key === 'Enter') {
                event.preventDefault();
                if (!this.jobRoleOpen) {
                    this.openJobRoleListbox();
                    return;
                }

                const idx = this.jobRoleActiveIndex >= 0 ? this.jobRoleActiveIndex : 0;
                if (idx < this.filteredJobRoleOptions.length) {
                    this.selectJobRoleOption(this.filteredJobRoleOptions[idx]);
                } else if (this.canCreateCustomJobRole) {
                    this.selectCustomJobRole();
                }
            }
        },

        selectJobRoleOption(opt) {
            this.jobRoleSelection = {
                id: opt.id,
                name: opt.name,
                canonical_name: opt.canonical_name,
                category_name: opt.category_name,
                is_keyword: opt.is_keyword,
                is_mapped: true,
                is_available: true,
                is_custom: false,
            };
            this.jobRoleQuery = opt.name;
            this.jobRoleOpen = false;
            this.jobRoleActiveIndex = -1;
            this.clearJobRoleErrors();
            this.isDirty = true;
        },

        selectCustomJobRole() {
            const name = this.trimmedJobRoleQuery;
            if (!name) {
                return;
            }

            this.jobRoleSelection = {
                id: null,
                name,
                canonical_name: null,
                category_name: null,
                is_keyword: false,
                is_mapped: false,
                is_available: true,
                is_custom: true,
            };
            this.jobRoleQuery = name;
            this.jobRoleOpen = false;
            this.jobRoleActiveIndex = -1;
            this.clearJobRoleErrors();
            this.isDirty = true;
        },

        clearJobRoleSelection() {
            this.jobRoleSelection = null;
            this.jobRoleQuery = '';
            this.clearJobRoleErrors();
            this.isDirty = true;
            this.openJobRoleListbox();
            this.$nextTick(() => document.getElementById('job_role_combobox')?.focus());
        },

        clearJobRoleErrors() {
            delete this.errors.job_role_id;
            delete this.errors.job_role_name;
        },

        // ---------------- Section 1–2 Helpers ----------------

        get descriptionLength() {
            return this.form.description.length;
        },

        get salaryPreview() {
            return formatSalary(this.form.salary_min, this.form.salary_max);
        },

        // ---------------- Section 3: ทักษะ (3-Step Wizard & Read-Only Cards) ----------------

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

        /** แตกตัวเลือกทักษะทั้งชื่อรายการกลางและคำพ้อง พร้อมคำอธิบายระดับ 1–5 จากรายการกลางแม่ */
        get allSkillOptions() {
            const options = [];

            this.skillsCatalog.forEach((skill) => {
                options.push({
                    key: `skill-${skill.id}`,
                    skill_id: skill.id,
                    canonical_id: skill.id,
                    name: skill.name,
                    canonical_name: skill.name,
                    display_label: skill.name,
                    description: skill.description ?? '',
                    category: skill.category ?? null,
                    level_descriptions: skill.level_descriptions ?? null,
                    is_keyword: false,
                });

                (skill.keywords ?? []).forEach((kw) => {
                    options.push({
                        key: `skill-${kw.id}`,
                        skill_id: kw.id,
                        canonical_id: skill.id,
                        name: kw.name,
                        canonical_name: skill.name,
                        display_label: `${kw.name} (จัดอยู่ในกลุ่ม ${skill.name})`,
                        description: skill.description ?? '',
                        category: skill.category ?? null,
                        level_descriptions: skill.level_descriptions ?? null,
                        is_keyword: true,
                    });
                });
            });

            return options;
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

        skillCardLevelLabel(level) {
            return SKILL_CARD_LEVELS.find((opt) => opt.value === level)?.label ?? `${level}`;
        },

        skillCardLevelShortName(level) {
            return SKILL_CARD_LEVELS.find((opt) => opt.value === level)?.shortName ?? '';
        },

        levelDescriptionFor(item, level) {
            if (!item) {
                return '';
            }

            const key = String(level ?? item.required_level);

            return item.level_descriptions?.[key] ?? DEFAULT_LEVEL_DESCRIPTIONS[key] ?? '';
        },

        levelDescription(item) {
            return this.levelDescriptionFor(item, item?.required_level);
        },

        levelLabel(level) {
            return SKILL_LEVEL_OPTIONS.find((option) => option.value === level)?.label ?? '';
        },

        // ---- Modal 3 ขั้นตอน (Skill Wizard) ----

        get activeWizardCategory() {
            return this.skillCategories.find((cat) => cat.slug === this.wizardCategorySlug) ?? null;
        },

        get isWizardLimitReached() {
            return this.wizardDraftSkills.length >= MAX_SKILLS;
        },

        get wizardRequiredCount() {
            return this.wizardDraftSkills.filter((item) => item.is_required).length;
        },

        get wizardCustomDraftSkills() {
            return this.wizardDraftSkills.filter(
                (item) => !item.category_slug && !item.category_name
            );
        },

        get trimmedWizardSearch() {
            return this.wizardSearch.trim();
        },

        get wizardFilteredOptions() {
            const keyword = this.trimmedWizardSearch.toLowerCase();
            const filterByCategory = this.wizardStep === 2 && Boolean(this.wizardCategorySlug);

            return this.allSkillOptions.filter(
                (opt) =>
                    (!filterByCategory || opt.category?.slug === this.wizardCategorySlug) &&
                    (!keyword ||
                        opt.name.toLowerCase().includes(keyword) ||
                        opt.canonical_name.toLowerCase().includes(keyword) ||
                        opt.description.toLowerCase().includes(keyword))
            );
        },

        get canCreateWizardCustomSkill() {
            const q = this.trimmedWizardSearch;
            if (!q) {
                return false;
            }

            const lower = q.toLowerCase();

            return !this.allSkillOptions.some((opt) => opt.name.toLowerCase() === lower);
        },

        get wizardCustomSkillButtonLabel() {
            return this.isWizardCustomSkillAdded(this.trimmedWizardSearch)
                ? `เลือกทักษะ '${this.trimmedWizardSearch}' ไว้แล้ว`
                : `+ เพิ่มทักษะใหม่ '${this.trimmedWizardSearch}' (รายการใหม่)`;
        },

        wizardCategoryTotalCount(category) {
            return this.allSkillOptions.filter((opt) => opt.category?.slug === category.slug)
                .length;
        },

        wizardCategorySelectedCount(category) {
            return this.wizardDraftSkills.filter(
                (item) =>
                    item.category_slug === category.slug ||
                    (Boolean(item.category_name) && item.category_name === category.name)
            ).length;
        },

        isWizardOptionSelected(opt) {
            return this.wizardDraftSkills.some(
                (item) =>
                    (item.skill_id !== null && item.skill_id === opt.skill_id) ||
                    item.name.toLowerCase() === opt.name.toLowerCase()
            );
        },

        isWizardCustomSkillAdded(rawName) {
            const lower = String(rawName ?? '')
                .trim()
                .toLowerCase();
            if (!lower) {
                return false;
            }

            return this.wizardDraftSkills.some((item) => item.name.toLowerCase() === lower);
        },

        openSkillWizardModal() {
            this.wizardDraftSkills = this.selectedSkills.map((item) => ({ ...item }));
            this.wizardStep = 1;
            this.wizardCategorySlug = '';
            this.wizardSearch = '';
            this.$refs.skillWizardDialog?.showModal();
        },

        closeSkillWizardModal() {
            this.$refs.skillWizardDialog?.close();
        },

        onSkillWizardClosed() {
            this.wizardSearch = '';
        },

        openWizardCategory(slug) {
            this.wizardCategorySlug = slug;
            this.wizardSearch = '';
            this.wizardStep = 2;
        },

        backToWizardCategories() {
            this.wizardSearch = '';
            this.wizardStep = 1;
        },

        goToWizardStep(step) {
            if (step === 1) {
                this.wizardSearch = '';
                this.wizardStep = 1;
                return;
            }

            if (step === 2 && this.wizardCategorySlug) {
                this.wizardSearch = '';
                this.wizardStep = 2;
                return;
            }

            if (step === 3 && this.wizardDraftSkills.length > 0) {
                this.wizardSearch = '';
                this.wizardStep = 3;
            }
        },

        backFromWizardStep3() {
            this.wizardSearch = '';
            this.wizardStep = this.wizardCategorySlug ? 2 : 1;
        },

        toggleWizardSkillOption(opt) {
            const existingIndex = this.wizardDraftSkills.findIndex(
                (item) =>
                    (item.skill_id !== null && item.skill_id === opt.skill_id) ||
                    item.name.toLowerCase() === opt.name.toLowerCase()
            );

            if (existingIndex >= 0) {
                this.wizardDraftSkills.splice(existingIndex, 1);
                return;
            }

            if (this.isWizardLimitReached) {
                return;
            }

            const previous = this.selectedSkills.find(
                (item) =>
                    (item.skill_id !== null && item.skill_id === opt.skill_id) ||
                    item.name.toLowerCase() === opt.name.toLowerCase()
            );

            this.wizardDraftSkills.push({
                uid: `id-${opt.skill_id}`,
                skill_id: opt.skill_id,
                skill_name: null,
                name: opt.name,
                canonical_name: opt.canonical_name,
                category_slug: opt.category?.slug ?? '',
                category_name: opt.category?.name ?? '',
                level_descriptions: opt.level_descriptions ?? null,
                required_level: previous?.required_level ?? DEFAULT_SKILL_LEVEL,
                is_required: previous?.is_required ?? true,
                is_mapped: true,
                is_available: true,
            });
        },

        addWizardCustomSkill() {
            const name = this.trimmedWizardSearch;
            if (!name || this.isWizardCustomSkillAdded(name) || this.isWizardLimitReached) {
                return;
            }

            const previous = this.selectedSkills.find(
                (item) => item.name.toLowerCase() === name.toLowerCase()
            );

            this.wizardDraftSkills.push({
                uid: `new-${name.toLowerCase()}`,
                skill_id: null,
                skill_name: name,
                name,
                canonical_name: null,
                category_slug: '',
                category_name: '',
                level_descriptions: null,
                required_level: previous?.required_level ?? DEFAULT_SKILL_LEVEL,
                is_required: previous?.is_required ?? true,
                is_mapped: false,
                is_available: true,
            });
            this.wizardSearch = '';
        },

        onWizardSearchEnter() {
            if (
                this.canCreateWizardCustomSkill &&
                !this.isWizardCustomSkillAdded(this.trimmedWizardSearch) &&
                !this.isWizardLimitReached
            ) {
                this.addWizardCustomSkill();
                return;
            }

            if (this.wizardFilteredOptions.length === 1) {
                this.toggleWizardSkillOption(this.wizardFilteredOptions[0]);
            }
        },

        removeWizardDraftSkill(index) {
            this.wizardDraftSkills.splice(index, 1);
        },

        setWizardSkillLevel(index, level) {
            if (this.wizardDraftSkills[index]) {
                this.wizardDraftSkills[index].required_level = level;
            }
        },

        setWizardSkillRequired(index, isRequired) {
            if (this.wizardDraftSkills[index]) {
                this.wizardDraftSkills[index].is_required = isRequired;
            }
        },

        confirmWizardSelection() {
            this.selectedSkills = this.wizardDraftSkills.map((item) => ({ ...item }));
            this.clearSkillErrors();
            this.isDirty = true;
            this.closeSkillWizardModal();
        },

        // ---- Modal แก้ไขรายละเอียดทักษะรายใบ ----

        openEditSkillModal(index) {
            const target = this.selectedSkills[index];
            if (!target) {
                return;
            }

            this.editingSkillIndex = index;
            this.editingSkillDraft = { ...target };
            this.$refs.skillEditDialog?.showModal();
        },

        closeEditSkillModal() {
            this.$refs.skillEditDialog?.close();
        },

        onEditSkillModalClosed() {
            this.editingSkillIndex = null;
            this.editingSkillDraft = null;
        },

        setEditingSkillLevel(level) {
            if (this.editingSkillDraft) {
                this.editingSkillDraft.required_level = level;
            }
        },

        setEditingSkillRequired(isRequired) {
            if (this.editingSkillDraft) {
                this.editingSkillDraft.is_required = isRequired;
            }
        },

        saveEditedSkill() {
            if (this.editingSkillIndex === null || !this.editingSkillDraft) {
                return;
            }

            const index = this.editingSkillIndex;
            if (this.selectedSkills[index]) {
                this.selectedSkills[index].required_level = this.editingSkillDraft.required_level;
                this.selectedSkills[index].is_required = this.editingSkillDraft.is_required;
                delete this.errors[`skills.${index}.required_level`];
                delete this.errors[`skills.${index}.is_required`];
                delete this.errors.skills;
                this.isDirty = true;
            }

            this.closeEditSkillModal();
        },

        // ---- การจัดการรายการบนหน้าหลักและข้อผิดพลาด ----

        removeSkill(index) {
            this.selectedSkills.splice(index, 1);
            this.clearSkillErrors();
            this.isDirty = true;
        },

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
                const [rolesResponse, skillsResponse, postingResponse] = await Promise.all([
                    fetchPublicJobRoles(),
                    fetchPublicSkills(),
                    sourceId ? getEmployerJobPosting(sourceId) : Promise.resolve(null),
                ]);

                this.jobRoles = rolesResponse.data ?? [];
                this.skillsCatalog = skillsResponse.data ?? [];
                this.form = emptyForm();
                this.jobRoleSelection = null;
                this.jobRoleQuery = '';
                this.selectedSkills = [];
                this.errors = {};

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

        /** หาข้อมูลหมวดหมู่และ level_descriptions จาก Catalog รองรับทั้ง ID รายการกลางและคำพ้อง */
        findSkillCatalogMeta(skillId, canonicalName, categoryName) {
            for (const canonical of this.skillsCatalog) {
                if (
                    canonical.id === skillId ||
                    (canonicalName && canonical.name === canonicalName) ||
                    (canonical.keywords ?? []).some((kw) => kw.id === skillId)
                ) {
                    return {
                        category_slug: canonical.category?.slug ?? '',
                        level_descriptions: canonical.level_descriptions ?? null,
                    };
                }
            }

            if (categoryName) {
                const matchedCat = this.skillCategories.find((cat) => cat.name === categoryName);
                if (matchedCat) {
                    return { category_slug: matchedCat.slug, level_descriptions: null };
                }
            }

            return { category_slug: '', level_descriptions: null };
        },

        fillFromPosting(posting) {
            const isCopy = this.mode === 'create';
            const removed = [];

            if (!isCopy) {
                this.original = posting;
            }

            // ตำแหน่งงาน
            if (posting.job_role) {
                const roleAvailable = posting.job_role.is_available !== false;
                if (isCopy && !roleAvailable) {
                    removed.push(`ตำแหน่งงาน "${posting.job_role.name}"`);
                } else {
                    const canonicalName = posting.job_role.canonical_name ?? null;
                    this.jobRoleSelection = {
                        id: posting.job_role.id,
                        name: posting.job_role.name,
                        canonical_name: canonicalName,
                        category_name: posting.job_role.category_name ?? null,
                        is_keyword: Boolean(
                            canonicalName && canonicalName !== posting.job_role.name
                        ),
                        is_mapped: posting.job_role.is_mapped !== false,
                        is_available: roleAvailable,
                        is_custom: false,
                    };
                    this.jobRoleQuery = posting.job_role.name;
                }
            }

            this.form = {
                title: posting.title ?? '',
                employment_type: posting.employment_type?.value ?? '',
                work_mode: posting.work_mode?.value ?? '',
                positions: toInputString(posting.positions ?? 1),
                description: posting.description ?? '',
                salary_min: toInputString(posting.salary_min),
                salary_max: toInputString(posting.salary_max),
                location: posting.location ?? '',
                expires_at: isCopy ? '' : toDateInputValue(posting.expires_at),
            };

            const skills = [];
            (posting.skills ?? []).forEach((skill) => {
                const isAvailable = skill.is_available !== false;
                if (isCopy && !isAvailable) {
                    removed.push(`ทักษะ "${skill.name}"`);
                    return;
                }

                const catalogMeta = this.findSkillCatalogMeta(
                    skill.skill_id,
                    skill.canonical_name,
                    skill.category_name
                );

                skills.push({
                    uid: `id-${skill.skill_id}`,
                    skill_id: skill.skill_id,
                    skill_name: null,
                    name: skill.name,
                    canonical_name: skill.canonical_name ?? null,
                    category_slug: catalogMeta.category_slug,
                    category_name: skill.category_name ?? '',
                    level_descriptions: catalogMeta.level_descriptions,
                    required_level: skill.required_level?.value ?? DEFAULT_SKILL_LEVEL,
                    is_required: skill.is_required !== false,
                    is_mapped: skill.is_mapped !== false,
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
            // หากผู้ใช้พิมพ์ค้างไว้ในช่องตำแหน่งงานโดยยังไม่ได้คลิกเลือกตัวเลือก ให้จับคู่อัตโนมัติหรือส่งเป็นคำใหม่
            let rolePayload = { job_role_id: null };
            if (this.jobRoleSelection) {
                rolePayload =
                    this.jobRoleSelection.id !== null
                        ? { job_role_id: this.jobRoleSelection.id }
                        : { job_role_name: this.jobRoleSelection.name };
            } else if (this.trimmedJobRoleQuery) {
                const exact = this.allJobRoleOptions.find(
                    (opt) => opt.name.toLowerCase() === this.trimmedJobRoleQuery.toLowerCase()
                );
                rolePayload = exact
                    ? { job_role_id: exact.id }
                    : { job_role_name: this.trimmedJobRoleQuery };
            }

            return {
                action,
                title: this.form.title.trim(),
                ...rolePayload,
                description: this.form.description,
                employment_type: this.form.employment_type || null,
                work_mode: this.form.work_mode || null,
                positions: toNumberOrNull(this.form.positions),
                location: this.form.location.trim() || null,
                salary_min: toNumberOrNull(this.form.salary_min),
                salary_max: toNumberOrNull(this.form.salary_max),
                expires_at: this.form.expires_at || null,
                skills: this.selectedSkills.map((item) =>
                    item.skill_id !== null
                        ? {
                              skill_id: item.skill_id,
                              required_level: item.required_level,
                              is_required: item.is_required,
                          }
                        : {
                              skill_name: item.skill_name ?? item.name,
                              required_level: item.required_level,
                              is_required: item.is_required,
                          }
                ),
            };
        },

        /**
         * ถ้าแก้ไขประกาศที่กำลังเผยแพร่ (approved) แล้วกดเปลี่ยนเป็นฉบับร่าง (save_draft)
         * ให้เปิด Modal ยืนยันก่อนซ่อนประกาศจากหน้าเว็บ; ส่วนการกดเผยแพร่ประกาศงาน (submit) บันทึกได้ทันที
         */
        requestSave(action) {
            if (this.saving || (action === 'submit' && !this.canSubmit)) {
                return;
            }

            if (this.isEditingApproved && action === 'save_draft') {
                this.$refs.approvedDraftConfirmDialog?.showModal();
                return;
            }

            this.save(action);
        },

        confirmApprovedDraftSave() {
            this.$refs.approvedDraftConfirmDialog?.close();
            this.save('save_draft');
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

            if (this.mode === 'edit' && error?.status === 409) {
                this.load();
            }
        },

        focusFirstInvalidField() {
            const skillFields = this.selectedSkills.flatMap((_, index) => [
                `skills.${index}`,
                `skills.${index}.skill_id`,
                `skills.${index}.skill_name`,
                `skills.${index}.required_level`,
                `skills.${index}.is_required`,
            ]);
            const order = [...BASE_FIELD_ORDER, ...skillFields];
            const firstKey = order.find((key) => this.errors[key]);

            if (firstKey === 'job_role_id' || firstKey === 'job_role_name') {
                document.getElementById('job_role_combobox')?.focus();
                return;
            }

            if (firstKey === 'skills') {
                (
                    document.getElementById('skill-picker-trigger') ??
                    document.getElementById('skills')
                )?.focus();
                return;
            }

            const rowMatch = firstKey?.match(/^skills\.(\d+)(?:\..+)?$/);

            focusFirstError(
                rowMatch ? { [`skill-row-${rowMatch[1]}`]: true } : this.errors,
                rowMatch ? [`skill-row-${rowMatch[1]}`] : order
            );
        },
    };
}
