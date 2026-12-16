import { ApiError, apiClient } from '../client.js';
import loginMock from '../../mocks/auth-login.json';
import registerEmployerMock from '../../mocks/auth-register-employer.json';
import meMock from '../../mocks/auth-me.json';

/*
 * สัญญา API: docs/api/auth.md
 *
 * Mock mode (VITE_USE_MOCKS=true): ใช้ทดสอบ UI ทุกสถานะได้โดยไม่ต้องรอ BE
 * - Login:    รหัสผ่าน "wrong" → 422 (อีเมลหรือรหัสผ่านไม่ถูกต้อง), อีเมลขึ้นต้นด้วย "admin" → ได้ผู้ใช้ admin
 * - Register: อีเมลที่มีคำว่า "taken" → 422 อีเมลซ้ำ (ฟอร์มต้องเด้งกลับ Step 1)
 * - Me:       ?mock_role=admin|employer และ ?mock_company_status=pending|approved|rejected บน URL ของหน้า
 */

const MOCK_DELAY_MS = 600;

const COMPANY_STATUS_LABELS = {
    pending: 'รอตรวจสอบ',
    approved: 'อนุมัติแล้ว',
    rejected: 'ไม่อนุมัติ',
};

function wait(ms = MOCK_DELAY_MS) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

function mockValidationError(errors) {
    return new ApiError({
        status: 422,
        code: 'VALIDATION_ERROR',
        message: 'ข้อมูลที่กรอกไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง',
        errors,
    });
}

async function mockCurrentUser() {
    await wait(300);

    const params = new URLSearchParams(window.location.search);
    if (params.get('mock_role') === 'admin') {
        return structuredClone(meMock.admin);
    }

    const response = structuredClone(meMock.employer);
    const status = params.get('mock_company_status') ?? 'pending';

    if (status in COMPANY_STATUS_LABELS) {
        response.data.company.status = { value: status, label: COMPANY_STATUS_LABELS[status] };
        if (status !== 'rejected') {
            response.data.company.rejection_reason = null;
        }
    }

    return response;
}

async function mockLogin({ email = '', password = '' }) {
    await wait();

    if (password === 'wrong') {
        throw mockValidationError({ email: ['อีเมลหรือรหัสผ่านไม่ถูกต้อง'] });
    }

    if (email.startsWith('admin')) {
        return { ...structuredClone(meMock.admin), message: loginMock.message };
    }

    return structuredClone(loginMock);
}

async function mockRegisterEmployer(payload) {
    await wait();

    if (payload.email?.includes('taken')) {
        throw mockValidationError({ email: ['อีเมลนี้ถูกใช้งานในระบบแล้ว'] });
    }

    const response = structuredClone(registerEmployerMock);
    response.data.name = payload.name;
    response.data.email = payload.email;
    response.data.company.name = payload.company_name;

    return response;
}

export function fetchCurrentUser() {
    return apiClient.get('/api/v1/auth/me', {
        mock: mockCurrentUser,
    });
}

/**
 * @param {{ email: string, password: string, remember?: boolean }} credentials
 */
export function login(credentials) {
    return apiClient.post('/api/v1/auth/login', credentials, {
        mock: () => mockLogin(credentials),
    });
}

/**
 * @param {{
 *   company_name: string,
 *   name: string,
 *   email: string,
 *   password: string,
 *   password_confirmation: string,
 *   contact_phone: string,
 *   website: string | null,
 *   description: string | null,
 * }} payload
 */
export function registerEmployer(payload) {
    return apiClient.post('/api/v1/auth/register/employer', payload, {
        mock: () => mockRegisterEmployer(payload),
    });
}

export function logout() {
    return apiClient.post('/api/v1/auth/logout', undefined, {
        mock: async () => {
            await wait(300);

            return { data: null, message: 'ออกจากระบบเรียบร้อยแล้ว' };
        },
    });
}
