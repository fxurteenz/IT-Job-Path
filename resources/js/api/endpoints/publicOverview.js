import { apiClient } from '../client.js';
import { wait } from '../mockUtils.js';
import overviewMock from '../../mocks/public-overview.json';

/*
 * สัญญา API: docs/api/public-overview.md
 */

/**
 * ตัวเลขสรุปภาพรวมของระบบ + ตำแหน่งงานยอดนิยม 6 อันดับแรก สำหรับหน้าแรก `/`
 *
 * @returns {Promise<{ data: {
 *   counts: { published_postings: number, approved_companies: number, approved_job_roles: number, approved_skills: number },
 *   top_job_roles: Array<{ id: number, name: string, slug: string, description: string | null,
 *     category: { id: number, name: string, slug: string }, total_approved_postings: number }>,
 * } }>}
 */
export function fetchPublicOverview() {
    return apiClient.get('/api/v1/public/overview', {
        mock: async () => {
            await wait(400);

            return structuredClone(overviewMock);
        },
    });
}
