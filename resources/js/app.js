import Alpine from 'alpinejs';
import { createAuthStore } from './stores/auth.js';
import { createToastStore } from './stores/toast.js';
import { systemStatusCard } from './components/systemStatusCard.js';
import { loginForm } from './components/loginForm.js';
import { registerEmployerForm } from './components/registerEmployerForm.js';
import { employerJobPostingList } from './components/employerJobPostingList.js';
import { employerDashboard } from './components/employerDashboard.js';
import { employerJobPostingForm } from './components/employerJobPostingForm.js';
import { jobRolesExplorer } from './components/jobRolesExplorer.js';
import { adminCompanies } from './components/adminCompanies.js';
import { adminJobPostings } from './components/adminJobPostings.js';
import { landingPage } from './components/landingPage.js';
import { adminDashboard } from './components/adminDashboard.js';
import { consumeFlash } from './utils/flash.js';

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
Alpine.data('loginForm', loginForm);
Alpine.data('registerEmployerForm', registerEmployerForm);
Alpine.data('employerJobPostingList', employerJobPostingList);
Alpine.data('employerDashboard', employerDashboard);
Alpine.data('employerJobPostingForm', employerJobPostingForm);
Alpine.data('jobRolesExplorer', jobRolesExplorer);
Alpine.data('adminCompanies', adminCompanies);
Alpine.data('adminJobPostings', adminJobPostings);
Alpine.data('landingPage', landingPage);
Alpine.data('adminDashboard', adminDashboard);

Alpine.start();

// แสดง Flash message ที่ส่งต่อมาจากหน้าก่อนหน้า (เช่น สมัครสมาชิกสำเร็จ / ออกจากระบบ)
const flash = consumeFlash();
if (flash?.message) {
    Alpine.store('toast').show(flash);
}
