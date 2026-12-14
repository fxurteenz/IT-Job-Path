import Alpine from 'alpinejs';
import { createAuthStore } from './stores/auth.js';
import { createToastStore } from './stores/toast.js';
import { systemStatusCard } from './components/systemStatusCard.js';

/**
 * Fallback สำหรับเบราว์เซอร์ที่ยังไม่รองรับ <dialog closedby="any"> โดยตรง (เช่น Safari รุ่นเก่า)
 * ตรวจสอบตำแหน่งคลิกเทียบกับกล่องของ <dialog> เพื่อแยกการคลิกบน ::backdrop ออกจากการคลิกเนื้อหาข้างใน
 */
function installDialogLightDismissFallback() {
    if (typeof HTMLDialogElement === 'undefined' || 'closedBy' in HTMLDialogElement.prototype) {
        return;
    }

    document.addEventListener('click', (event) => {
        const dialog = event.target;
        if (!(dialog instanceof HTMLDialogElement)) {
            return;
        }

        if (!dialog.open || dialog.getAttribute('closedby') !== 'any') {
            return;
        }

        const rect = dialog.getBoundingClientRect();
        const clickedInsideBox =
            rect.top <= event.clientY &&
            event.clientY <= rect.top + rect.height &&
            rect.left <= event.clientX &&
            event.clientX <= rect.left + rect.width;

        if (!clickedInsideBox) {
            dialog.close();
        }
    });
}

installDialogLightDismissFallback();

window.Alpine = Alpine;

Alpine.store('auth', createAuthStore());
Alpine.store('toast', createToastStore());

Alpine.data('systemStatusCard', systemStatusCard);

Alpine.start();
