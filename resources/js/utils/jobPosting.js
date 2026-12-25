/*
 * Utility กลางของระบบประกาศงาน (docs/fe/employer-job-postings.md ข้อ 3)
 * ค่า value/label ต้องตรงกับ Enum ฝั่ง BE ใน app/Enums/ เสมอ
 */

/** ตรงกับ App\Enums\JobPostingStatus (ฝั่งประกาศงานไม่มีสถานะ pending แล้ว — เผยแพร่ทันทีแบบ Post-Moderation) */
export const JOB_POSTING_STATUS_OPTIONS = [
    { value: 'draft', label: 'ฉบับร่าง' },
    { value: 'approved', label: 'เผยแพร่แล้ว' },
    { value: 'rejected', label: 'ไม่อนุมัติ' },
    { value: 'closed', label: 'ปิดรับสมัคร' },
];

/** ตรงกับ App\Enums\EmploymentType */
export const EMPLOYMENT_TYPE_OPTIONS = [
    { value: 'full_time', label: 'งานประจำ (Full-time)' },
    { value: 'part_time', label: 'พาร์ทไทม์ (Part-time)' },
    { value: 'contract', label: 'สัญญาจ้าง (Contract)' },
    { value: 'internship', label: 'ฝึกงาน (Internship)' },
    { value: 'cooperative', label: 'สหกิจศึกษา (Co-op)' },
];

/** ตรงกับ App\Enums\WorkMode */
export const WORK_MODE_OPTIONS = [
    { value: 'onsite', label: 'ทำงานที่สำนักงาน (On-site)' },
    { value: 'hybrid', label: 'ไฮบริด (Hybrid)' },
    { value: 'remote', label: 'ทำงานทางไกล (Remote)' },
];

/** ตรงกับ App\Enums\SkillLevel — label = ชื่อเต็ม, shortLabel = ชื่อย่อ */
export const SKILL_LEVEL_OPTIONS = [
    { value: 1, label: 'ระดับ 1: พื้นฐานความรู้ (Awareness)', shortLabel: 'พื้นฐานความรู้' },
    { value: 2, label: 'ระดับ 2: ปฏิบัติงานเบื้องต้น (Basic)', shortLabel: 'ปฏิบัติงานเบื้องต้น' },
    {
        value: 3,
        label: 'ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)',
        shortLabel: 'ปฏิบัติงานได้ด้วยตนเอง',
    },
    { value: 4, label: 'ระดับ 4: ชำนาญการ (Advanced)', shortLabel: 'ชำนาญการ' },
    { value: 5, label: 'ระดับ 5: เชี่ยวชาญพิเศษ (Expert)', shortLabel: 'เชี่ยวชาญพิเศษ' },
];

const TIME_ZONE = 'Asia/Bangkok';
const numberFormatter = new Intl.NumberFormat('th-TH');
// th-TH ใช้ปฏิทินพุทธศักราชโดยอัตโนมัติ → "28 ก.พ. 2570"
const thaiDateFormatter = new Intl.DateTimeFormat('th-TH', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: TIME_ZONE,
});
// en-CA จัดรูปแบบวันที่เป็น YYYY-MM-DD ตรงกับค่าที่ <input type="date"> ต้องการ
const ymdFormatter = new Intl.DateTimeFormat('en-CA', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    timeZone: TIME_ZONE,
});

/** แปลงค่าจาก API หรือช่องกรอก ('' / null / undefined / '30000' / 30000) เป็นตัวเลขหรือ null */
function toAmount(value) {
    if (value === null || value === undefined || value === '') {
        return null;
    }

    const amount = Number(value);

    return Number.isFinite(amount) ? amount : null;
}

/**
 * ข้อความเงินเดือนสำหรับแสดงผล (ใช้ทั้งการ์ดในหน้ารายการและพรีวิวในฟอร์ม)
 *
 * formatSalary(null, null)   → "เงินเดือนตามตกลง"
 * formatSalary(28000, null)  → "เริ่มต้น 28,000 บาท"
 * formatSalary(null, 45000)  → "สูงสุดไม่เกิน 45,000 บาท"
 * formatSalary(30000, 30000) → "30,000 บาท"
 * formatSalary(30000, 45000) → "30,000 – 45,000 บาท"
 */
export function formatSalary(min, max) {
    const low = toAmount(min);
    const high = toAmount(max);

    if (low === null && high === null) {
        return 'เงินเดือนตามตกลง';
    }

    if (high === null) {
        return `เริ่มต้น ${numberFormatter.format(low)} บาท`;
    }

    if (low === null) {
        return `สูงสุดไม่เกิน ${numberFormatter.format(high)} บาท`;
    }

    if (low === high) {
        return `${numberFormatter.format(low)} บาท`;
    }

    return `${numberFormatter.format(low)} – ${numberFormatter.format(high)} บาท`;
}

/**
 * ISO-8601 → วันที่ไทยอ่านง่าย เช่น "28 ก.พ. 2570" (คืน "—" เมื่อไม่มีค่าหรือรูปแบบผิด)
 */
export function formatThaiDate(iso) {
    const date = iso ? new Date(iso) : null;

    return date && !Number.isNaN(date.getTime()) ? thaiDateFormatter.format(date) : '—';
}

/**
 * ISO-8601 → "YYYY-MM-DD" ตามเวลาไทย สำหรับ <input type="date"> (คืน "" เมื่อไม่มีค่า)
 * เช่น "2027-02-28T23:59:59+07:00" → "2027-02-28"
 */
export function toDateInputValue(iso) {
    if (!iso) {
        return '';
    }

    if (/^\d{4}-\d{2}-\d{2}$/.test(iso)) {
        return iso;
    }

    const date = new Date(iso);

    return Number.isNaN(date.getTime()) ? '' : ymdFormatter.format(date);
}

/**
 * สถานะประกาศ → variant ของ <x-ui.badge>
 *
 * @param {string} statusValue draft | pending | approved | rejected | closed
 * @returns {'neutral' | 'warning' | 'success' | 'danger' | 'primary'}
 */
export function statusBadgeVariant(statusValue) {
    return (
        {
            draft: 'neutral',
            pending: 'warning',
            approved: 'success',
            rejected: 'danger',
            closed: 'primary',
        }[statusValue] ?? 'neutral'
    );
}

/**
 * หา label จาก value ในชุดตัวเลือก (คืน null ถ้าไม่พบ)
 *
 * @param {Array<{ value: string | number, label: string }>} options
 * @param {string | number} value
 */
export function optionLabel(options, value) {
    return options.find((option) => option.value === value)?.label ?? null;
}
