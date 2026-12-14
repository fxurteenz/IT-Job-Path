import { apiClient } from '../client.js';
import jobRolesMock from '../../mocks/job-roles.json';

export function fetchPublicJobRoles(params = {}) {
    return apiClient.get('/api/v1/public/job-roles', {
        params,
        mock: () => jobRolesMock.list,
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
