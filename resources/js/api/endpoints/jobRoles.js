import { apiClient } from '../client.js';
import jobRolesMock from '../../mocks/job-roles.json';

export function fetchPublicJobRoles(params = {}) {
    return apiClient.get('/api/v1/public/job-roles', {
        params,
        mock: () => {
            const keyword = params.q?.trim().toLowerCase() ?? '';
            const category = params.category ?? '';
            const data = structuredClone(jobRolesMock.list.data)
                .filter((role) => !category || role.category?.slug === category)
                .filter(
                    (role) =>
                        !keyword ||
                        role.name.toLowerCase().includes(keyword) ||
                        (role.keywords ?? []).some((kw) => kw.name.toLowerCase().includes(keyword))
                );

            return { data };
        },
    });
}

export function fetchJobRoleSkillSummary(slug, period = 'all') {
    return apiClient.get(`/api/v1/public/job-roles/${encodeURIComponent(slug)}/skills`, {
        params: { period },
        mock: () => ({
            data: {
                ...jobRolesMock.skillSummary.data,
                period,
            },
        }),
    });
}
