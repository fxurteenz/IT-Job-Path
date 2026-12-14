/**
 * มาตรฐาน Error Object ที่แปลงจาก API Response (/api/v1/*)
 */
export class ApiError extends Error {
    /**
     * @param {{ status: number, code: string, message: string, errors?: Record<string, string[]> }} params
     */
    constructor({ status, code, message, errors = {} }) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.code = code;
        this.errors = errors;
    }

    firstError(field) {
        return this.errors?.[field]?.[0] ?? null;
    }
}

const MUTATING_METHODS = new Set(['POST', 'PUT', 'PATCH', 'DELETE']);
let csrfInitialized = false;

function readCookie(name) {
    const match = document.cookie.split('; ').find((entry) => entry.startsWith(`${name}=`));

    return match ? decodeURIComponent(match.split('=').slice(1).join('=')) : null;
}

export async function ensureCsrfCookie(force = false) {
    if (csrfInitialized && !force && readCookie('XSRF-TOKEN')) {
        return;
    }

    await fetch('/sanctum/csrf-cookie', {
        method: 'GET',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    csrfInitialized = true;
}

export function isMockEnabled() {
    return import.meta.env.VITE_USE_MOCKS === 'true';
}

/**
 * เรียกใช้งาน REST API กลางของโปรเจกต์ (/api/v1/*)
 *
 * @param {string} path เช่น '/api/v1/health' หรือ '/api/v1/public/job-roles'
 * @param {{
 *   method?: string,
 *   params?: Record<string, string | number | boolean | null | undefined>,
 *   body?: unknown,
 *   headers?: Record<string, string>,
 *   mock?: () => unknown | Promise<unknown>,
 *   redirectOn401?: boolean,
 * }} options
 */
export async function apiRequest(path, options = {}) {
    const {
        method = 'GET',
        params = undefined,
        body = undefined,
        headers = {},
        mock = undefined,
        redirectOn401 = false,
    } = options;

    if (isMockEnabled() && typeof mock === 'function') {
        return await mock();
    }

    const upperMethod = method.toUpperCase();

    if (MUTATING_METHODS.has(upperMethod)) {
        await ensureCsrfCookie();
    }

    const url = new URL(path, window.location.origin);
    if (params) {
        Object.entries(params).forEach(([key, value]) => {
            if (value !== undefined && value !== null && value !== '') {
                url.searchParams.set(key, String(value));
            }
        });
    }

    const isFormData = body instanceof FormData;
    const xsrfToken = readCookie('XSRF-TOKEN');

    const buildHeaders = () => ({
        Accept: 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        ...(body !== undefined && !isFormData ? { 'Content-Type': 'application/json' } : {}),
        ...(xsrfToken ? { 'X-XSRF-TOKEN': xsrfToken } : {}),
        ...headers,
    });

    let response = await fetch(url.toString(), {
        method: upperMethod,
        credentials: 'same-origin',
        headers: buildHeaders(),
        body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
    });

    // กรณี CSRF Token หมดอายุ (419) ให้ขอ Cookie ใหม่แล้วลองซ้ำ 1 ครั้งอัตโนมัติ
    if (response.status === 419 && MUTATING_METHODS.has(upperMethod)) {
        await ensureCsrfCookie(true);
        const refreshedToken = readCookie('XSRF-TOKEN');
        response = await fetch(url.toString(), {
            method: upperMethod,
            credentials: 'same-origin',
            headers: {
                ...buildHeaders(),
                ...(refreshedToken ? { 'X-XSRF-TOKEN': refreshedToken } : {}),
            },
            body: body === undefined ? undefined : isFormData ? body : JSON.stringify(body),
        });
    }

    let payload = null;
    const contentType = response.headers.get('content-type') ?? '';
    if (contentType.includes('application/json')) {
        payload = await response.json();
    }

    if (!response.ok) {
        if (response.status === 401 && redirectOn401 && window.location.pathname !== '/login') {
            window.location.assign('/login');
        }

        throw new ApiError({
            status: response.status,
            code: payload?.code ?? 'HTTP_ERROR',
            message: payload?.message ?? 'ไม่สามารถเชื่อมต่อกับระบบได้ กรุณาลองใหม่อีกครั้ง',
            errors: payload?.errors ?? {},
        });
    }

    return payload;
}

export const apiClient = {
    get: (path, options = {}) => apiRequest(path, { ...options, method: 'GET' }),
    post: (path, body, options = {}) => apiRequest(path, { ...options, method: 'POST', body }),
    put: (path, body, options = {}) => apiRequest(path, { ...options, method: 'PUT', body }),
    patch: (path, body, options = {}) => apiRequest(path, { ...options, method: 'PATCH', body }),
    delete: (path, options = {}) => apiRequest(path, { ...options, method: 'DELETE' }),
};
