import { apiClient } from '../client.js';

export function fetchHealth() {
    return apiClient.get('/api/v1/health', {
        mock: () => ({
            data: {
                status: 'ok',
                app: 'IT-Job-Path (Mock Mode)',
                version: 'v1',
                timestamp: new Date().toISOString(),
            },
        }),
    });
}
