import { apiClient } from '../client.js';
import { wait } from '../mockUtils.js';
import skillsMock from '../../mocks/skills.json';

/*
 * สัญญา API: docs/api/skills.md
 */

/**
 * Mock: กรองแบบเดียวกับ BE — category = slug ของหมวด, q = ค้นในชื่อหรือคำอธิบาย (ไม่สนตัวพิมพ์เล็ก/ใหญ่)
 * และเรียงตาม category.sort_order แล้วตามชื่อ
 */
async function mockSkills({ category, q } = {}) {
    await wait(300);

    const keyword = q?.trim().toLowerCase() ?? '';

    const data = structuredClone(skillsMock.data)
        .filter((skill) => !category || skill.category.slug === category)
        .filter(
            (skill) =>
                !keyword ||
                skill.name.toLowerCase().includes(keyword) ||
                (skill.description ?? '').toLowerCase().includes(keyword) ||
                (skill.keywords ?? []).some((kw) => kw.name.toLowerCase().includes(keyword))
        )
        .sort(
            (a, b) =>
                a.category.sort_order - b.category.sort_order || a.name.localeCompare(b.name, 'th')
        );

    return { data };
}

/**
 * รายการทักษะที่อนุมัติแล้ว พร้อม category และ level_descriptions["1".."5"]
 * (ไม่แบ่งหน้า — Skill Picker โหลดครั้งเดียวแล้วกรองฝั่ง Client ได้)
 *
 * @param {{ category?: string, q?: string }} params
 * @returns {Promise<{ data: Array<object> }>}
 */
export function fetchPublicSkills(params = {}) {
    return apiClient.get('/api/v1/public/skills', {
        params,
        mock: () => mockSkills(params),
    });
}
