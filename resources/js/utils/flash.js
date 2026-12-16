/**
 * Flash message ข้ามหน้า (เช่น สมัครสำเร็จ → พาไปหน้า Login แล้วแสดง Toast)
 * เก็บใน sessionStorage และถูกอ่านแล้วลบทิ้งครั้งเดียวตอนโหลดหน้าถัดไป (ดู resources/js/app.js)
 */
const FLASH_KEY = 'itjobpath:flash';

/**
 * @param {{ message: string, variant?: 'info' | 'success' | 'warning' | 'danger' }} flash
 */
export function setFlash({ message, variant = 'info' }) {
    try {
        sessionStorage.setItem(FLASH_KEY, JSON.stringify({ message, variant }));
    } catch {
        // sessionStorage ใช้ไม่ได้ (เช่น Private mode บางเบราว์เซอร์) — ข้ามการแจ้งเตือนข้ามหน้าไป
    }
}

/**
 * @returns {{ message: string, variant: string } | null}
 */
export function consumeFlash() {
    try {
        const raw = sessionStorage.getItem(FLASH_KEY);
        if (!raw) {
            return null;
        }

        sessionStorage.removeItem(FLASH_KEY);

        return JSON.parse(raw);
    } catch {
        return null;
    }
}
