import { apiClient } from '../client.js';

export function fetchCurrentUser() {
    return apiClient.get('/api/v1/auth/me');
}
