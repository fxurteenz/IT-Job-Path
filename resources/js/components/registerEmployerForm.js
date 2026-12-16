import { ApiError } from '../api/client.js';
import { registerEmployer } from '../api/endpoints/auth.js';
import { setFlash } from '../utils/flash.js';
import { firstErrors, focusFirstError, hasErrors, isEmail, isHttpUrl } from '../utils/form.js';

export const DESCRIPTION_MAX_LENGTH = 2000;

const STEP_FIELDS = {
    1: ['company_name', 'name', 'email', 'password', 'password_confirmation'],
    2: ['contact_phone', 'website', 'description'],
};

const ALL_FIELDS = [...STEP_FIELDS[1], ...STEP_FIELDS[2]];

/**
 * ตรวจข้อมูลฝั่ง Client ตามกฎใน docs/api/auth.md ข้อ 1 (BE ตรวจซ้ำอีกชั้นเสมอ)
 */
function validateStep(step, form) {
    const errors = {};

    if (step === 1) {
        if (!form.company_name.trim()) {
            errors.company_name = 'กรุณากรอกชื่อบริษัท / องค์กร';
        } else if (form.company_name.trim().length > 255) {
            errors.company_name = 'ชื่อบริษัทต้องไม่เกิน 255 ตัวอักษร';
        }

        if (!form.name.trim()) {
            errors.name = 'กรุณากรอกชื่อ-นามสกุลผู้ติดต่อ';
        } else if (form.name.trim().length > 255) {
            errors.name = 'ชื่อผู้ติดต่อต้องไม่เกิน 255 ตัวอักษร';
        }

        if (!form.email.trim()) {
            errors.email = 'กรุณากรอกอีเมล';
        } else if (!isEmail(form.email.trim())) {
            errors.email = 'รูปแบบอีเมลไม่ถูกต้อง';
        }

        if (!form.password) {
            errors.password = 'กรุณากรอกรหัสผ่าน';
        } else if (form.password.length < 8) {
            errors.password = 'รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร';
        }

        if (!form.password_confirmation) {
            errors.password_confirmation = 'กรุณายืนยันรหัสผ่าน';
        } else if (form.password_confirmation !== form.password) {
            errors.password_confirmation = 'การยืนยันรหัสผ่านไม่ตรงกัน';
        }
    }

    if (step === 2) {
        if (!form.contact_phone.trim()) {
            errors.contact_phone = 'กรุณากรอกเบอร์โทรศัพท์ติดต่อ';
        } else if (form.contact_phone.trim().length > 30) {
            errors.contact_phone = 'เบอร์โทรศัพท์ต้องไม่เกิน 30 ตัวอักษร';
        }

        if (form.website.trim() && !isHttpUrl(form.website.trim())) {
            errors.website = 'เว็บไซต์ต้องขึ้นต้นด้วย http:// หรือ https://';
        }

        if (form.description.length > DESCRIPTION_MAX_LENGTH) {
            errors.description = 'รายละเอียดบริษัทต้องไม่เกิน 2,000 ตัวอักษร';
        }
    }

    return errors;
}

/**
 * ฟอร์มลงทะเบียนผู้ประกอบการแบบ 2 Step ยิง API ครั้งเดียว — POST /api/v1/auth/register/employer
 *
 * @param {{ loginUrl?: string }} options
 */
export function registerEmployerForm({ loginUrl = '/login' } = {}) {
    return {
        step: 1,
        form: {
            company_name: '',
            name: '',
            email: '',
            password: '',
            password_confirmation: '',
            contact_phone: '',
            website: '',
            description: '',
        },
        errors: {},
        formError: '',
        submitting: false,
        descriptionMaxLength: DESCRIPTION_MAX_LENGTH,

        get descriptionCounter() {
            const used = this.form.description.length.toLocaleString('th-TH');
            const max = DESCRIPTION_MAX_LENGTH.toLocaleString('th-TH');

            return `${used} / ${max} ตัวอักษร`;
        },

        goToStep(step) {
            this.step = step;
            this.$nextTick(() => this.$refs[`step${step}Legend`]?.focus());
        },

        next() {
            this.formError = '';
            this.errors = validateStep(1, this.form);
            if (hasErrors(this.errors)) {
                focusFirstError(this.errors, STEP_FIELDS[1]);
                return;
            }

            this.goToStep(2);
        },

        back() {
            this.formError = '';
            this.goToStep(1);
        },

        payload() {
            return {
                company_name: this.form.company_name.trim(),
                name: this.form.name.trim(),
                email: this.form.email.trim(),
                password: this.form.password,
                password_confirmation: this.form.password_confirmation,
                contact_phone: this.form.contact_phone.trim(),
                website: this.form.website.trim() || null,
                description: this.form.description.trim() || null,
            };
        },

        async submit() {
            if (this.step === 1) {
                this.next();
                return;
            }

            if (this.submitting) {
                return;
            }

            this.formError = '';
            this.errors = validateStep(2, this.form);
            if (hasErrors(this.errors)) {
                focusFirstError(this.errors, STEP_FIELDS[2]);
                return;
            }

            this.submitting = true;
            try {
                const response = await registerEmployer(this.payload());

                // สัญญากำหนดว่าไม่ Auto-login หลังสมัคร → แจ้งผลแล้วพาไปหน้า Login
                setFlash({
                    message:
                        response?.message ??
                        'ลงทะเบียนผู้ประกอบการเรียบร้อยแล้ว กรุณาเข้าสู่ระบบเพื่อติดตามสถานะการตรวจสอบข้อมูลบริษัท',
                    variant: 'success',
                });
                window.location.assign(loginUrl);
            } catch (error) {
                this.submitting = false;

                if (error instanceof ApiError && error.status === 422) {
                    this.errors = firstErrors(error.errors);

                    if (!ALL_FIELDS.some((field) => this.errors[field])) {
                        this.formError = error.message;
                        return;
                    }

                    // Error อยู่ในฟิลด์ของ Step 1 (เช่น อีเมลซ้ำ) → สลับกลับไป Step 1 อัตโนมัติ
                    const targetStep = STEP_FIELDS[1].some((field) => this.errors[field]) ? 1 : 2;
                    this.step = targetStep;
                    this.$nextTick(() => focusFirstError(this.errors, STEP_FIELDS[targetStep]));
                    return;
                }

                this.formError = error?.message ?? 'ไม่สามารถส่งข้อมูลได้ กรุณาลองใหม่อีกครั้ง';
            }
        },
    };
}
