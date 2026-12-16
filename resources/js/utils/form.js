/**
 * แปลง errors จาก 422 VALIDATION_ERROR ({ field: [msg, ...] }) เป็น { field: msg } สำหรับผูกกับ <x-ui.input error-bind>
 *
 * @param {Record<string, string[] | string>} errors
 * @returns {Record<string, string>}
 */
export function firstErrors(errors = {}) {
    return Object.fromEntries(
        Object.entries(errors).map(([field, messages]) => [
            field,
            Array.isArray(messages) ? (messages[0] ?? '') : String(messages ?? ''),
        ])
    );
}

export function hasErrors(errors) {
    return Object.values(errors).some(Boolean);
}

/**
 * โฟกัสช่องแรกที่มี Error ตามลำดับที่ระบุ (id ของ input ต้องตรงกับชื่อฟิลด์)
 *
 * @param {Record<string, string>} errors
 * @param {string[]} fieldOrder
 */
export function focusFirstError(errors, fieldOrder) {
    const field = fieldOrder.find((name) => errors[name]);
    if (field) {
        document.getElementById(field)?.focus();
    }
}

export function isEmail(value) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
}

export function isHttpUrl(value) {
    try {
        const url = new URL(value);

        return url.protocol === 'http:' || url.protocol === 'https:';
    } catch {
        return false;
    }
}
