import { ApiError, isMockEnabled } from '../api/client.js';
import { login } from '../api/endpoints/auth.js';
import { setFlash } from '../utils/flash.js';
import { firstErrors, focusFirstError, hasErrors, isEmail } from '../utils/form.js';

const FIELDS = ['email', 'password'];

function validate(form) {
    const errors = { email: '', password: '' };

    if (!form.email.trim()) {
        errors.email = 'กรุณากรอกอีเมล';
    } else if (!isEmail(form.email.trim())) {
        errors.email = 'รูปแบบอีเมลไม่ถูกต้อง';
    }

    if (!form.password) {
        errors.password = 'กรุณากรอกรหัสผ่าน';
    }

    return errors;
}

/**
 * ฟอร์มเข้าสู่ระบบ — POST /api/v1/auth/login (docs/api/auth.md ข้อ 2)
 *
 * @param {{ redirects?: Record<string, string> }} options URL ปลายทางตาม role.value และ default
 */
export function loginForm({ redirects = {} } = {}) {
    return {
        form: { email: '', password: '', remember: false },
        errors: { email: '', password: '' },
        formError: '',
        submitting: false,

        async submit() {
            if (this.submitting) {
                return;
            }

            this.formError = '';
            this.errors = validate(this.form);
            if (hasErrors(this.errors)) {
                focusFirstError(this.errors, FIELDS);
                return;
            }

            this.submitting = true;
            try {
                const response = await login({
                    email: this.form.email.trim(),
                    password: this.form.password,
                    remember: this.form.remember,
                });

                const user = response?.data ?? null;
                this.$store.auth.user = user;
                this.$store.auth.loaded = true;

                const message = response?.message ?? 'เข้าสู่ระบบเรียบร้อยแล้ว';
                const target = redirects[user?.role?.value] ?? redirects.default ?? '/';

                // Mock mode ไม่มี Session จริง ถ้า redirect ไปหน้าที่มี middleware auth จะถูกเด้งกลับมาหน้านี้
                if (isMockEnabled()) {
                    this.$store.toast.show({
                        message: `${message} (โหมด Mock: ไม่มี Session จริง จึงไม่พาไปยัง ${target})`,
                        variant: 'success',
                    });
                    this.submitting = false;
                    return;
                }

                setFlash({ message, variant: 'success' });
                window.location.assign(target);
            } catch (error) {
                this.submitting = false;

                if (error instanceof ApiError && error.status === 422) {
                    this.errors = { email: '', password: '', ...firstErrors(error.errors) };
                    if (!hasErrors(this.errors)) {
                        this.formError = error.message;
                    }
                    this.$nextTick(() => focusFirstError(this.errors, FIELDS));
                    return;
                }

                this.formError = error?.message ?? 'ไม่สามารถเข้าสู่ระบบได้ กรุณาลองใหม่อีกครั้ง';
            }
        },
    };
}
