import { ApiError } from '../api/client.js';
import { SKILL_LEVEL_OPTIONS } from './jobPosting.js';

/*
 * Helper กลางสำหรับแสดงผลสถิติความต้องการทักษะ (docs/api/job-roles.md)
 * ใช้ร่วมกันระหว่างหน้า /job-roles (jobRolesExplorer.js) และหน้าแรก (landingPage.js)
 * เพื่อให้สี แท่งสะสม และรูปแบบตัวเลขตรงกันทุกหน้า
 */

/**
 * สีของระดับ 1–5 ในแท่งสะสม: แยกสีตามระดับ (token --color-level-* ใน app.css)
 * ใช้ทั้งแท่งและสัญลักษณ์สีของตัวเลขใต้แท่ง — ตัวเลข/ชื่อระดับต้องแสดงกำกับเสมอ
 */
const LEVEL_COLOR_CLASSES = {
    1: 'bg-level-1',
    2: 'bg-level-2',
    3: 'bg-level-3',
    4: 'bg-level-4',
    5: 'bg-level-5',
};

/** สเกลระดับ 1–5 พร้อมสี (value, label, shortLabel, colorClass) */
export const LEVEL_LEGEND = SKILL_LEVEL_OPTIONS.map((option) => ({
    ...option,
    colorClass: LEVEL_COLOR_CLASSES[option.value],
}));

const numberFormatter = new Intl.NumberFormat('th-TH');
const NETWORK_ERROR_MESSAGE = 'ไม่สามารถเชื่อมต่อกับระบบได้ กรุณาตรวจสอบการเชื่อมต่ออินเทอร์เน็ตแล้วลองใหม่';

export function formatNumber(value) {
    return numberFormatter.format(value ?? 0);
}

/**
 * ข้อความ Error ภาษาไทยสำหรับผู้ใช้
 * (Error ที่ไม่ใช่ ApiError เช่น เครือข่ายล่ม จะมีข้อความภาษาอังกฤษจากเบราว์เซอร์)
 */
export function userMessage(error, fallback) {
    return error instanceof ApiError ? error.message || fallback : NETWORK_ERROR_MESSAGE;
}

/** "85.0%" */
export function demandLabel(percent) {
    return `${Number(percent ?? 0).toFixed(1)}%`;
}

/** ความกว้างของแถบความต้องการ จำกัดที่ 0–100% */
export function demandWidth(percent) {
    return `${Math.min(Math.max(Number(percent ?? 0), 0), 100)}%`;
}

/**
 * แบ่ง level_distribution ({"1".."5": count}) เป็น 5 ส่วน พร้อม % ความกว้างในแท่งสะสม
 * @returns {Array<{ level: number, count: number, percent: number, width: string, label: string, colorClass: string }>}
 */
export function levelSegments(distribution = {}) {
    const counts = LEVEL_LEGEND.map((option) => Number(distribution?.[String(option.value)] ?? 0));
    const total = counts.reduce((sum, count) => sum + count, 0);

    return LEVEL_LEGEND.map((option, index) => {
        const percent = total > 0 ? (counts[index] / total) * 100 : 0;

        return {
            level: option.value,
            count: counts[index],
            percent,
            width: `${percent}%`,
            label: option.label,
            colorClass: option.colorClass,
        };
    });
}

/** ข้อความสำหรับโปรแกรมอ่านหน้าจอ เช่น "ระดับ 1: 0 ประกาศ, ระดับ 2: 4 ประกาศ, ..." */
export function distributionLabel(distribution = {}) {
    return levelSegments(distribution)
        .map((segment) => `ระดับ ${segment.level}: ${formatNumber(segment.count)} ประกาศ`)
        .join(', ');
}
