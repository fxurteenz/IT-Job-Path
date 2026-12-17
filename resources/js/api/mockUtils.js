import { ApiError } from './client.js';

/*
 * ตัวช่วยสำหรับ Mock handler ใน resources/js/api/endpoints/*.js (ใช้เฉพาะ VITE_USE_MOCKS=true)
 */

export const MOCK_DELAY_MS = 600;

/**
 * หน่วงเวลาให้เห็นสถานะ loading เหมือนเรียก API จริง
 */
export function wait(ms = MOCK_DELAY_MS) {
    return new Promise((resolve) => setTimeout(resolve, ms));
}

/**
 * สร้าง ApiError รูปแบบเดียวกับที่ client.js แปลงจาก Response จริง (docs/api/README.md ข้อ 4)
 *
 * @param {number} status
 * @param {string} code
 * @param {string} message
 * @param {Record<string, string[]>} errors
 */
export function mockError(status, code, message, errors = {}) {
    return new ApiError({ status, code, message, errors });
}

export function mockValidationError(errors) {
    return mockError(422, 'VALIDATION_ERROR', 'ข้อมูลที่กรอกไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง', errors);
}

const COMPANY_STATUSES = ['pending', 'approved', 'rejected'];
const COMPANY_STATUS_KEY = 'itjobpath:mock:company_status';

/**
 * สถานะบริษัทจำลองของผู้ใช้ปัจจุบัน — ใช้ร่วมกันทั้ง /auth/me และ /employer/job-postings
 * ตั้งค่าด้วย ?mock_company_status=pending|approved|rejected บน URL หน้าใดก็ได้
 * แล้วระบบจะจำค่าไว้ใน sessionStorage ให้หน้าถัดไปใช้ต่อ (ค่าเริ่มต้น: approved)
 *
 * @returns {'pending' | 'approved' | 'rejected'}
 */
export function mockCompanyStatus() {
    const fromUrl = new URLSearchParams(globalThis.location?.search ?? '').get(
        'mock_company_status'
    );

    try {
        if (COMPANY_STATUSES.includes(fromUrl)) {
            sessionStorage.setItem(COMPANY_STATUS_KEY, fromUrl);
            return fromUrl;
        }

        const saved = sessionStorage.getItem(COMPANY_STATUS_KEY);
        if (COMPANY_STATUSES.includes(saved)) {
            return saved;
        }
    } catch {
        if (COMPANY_STATUSES.includes(fromUrl)) {
            return fromUrl;
        }
    }

    return 'approved';
}
