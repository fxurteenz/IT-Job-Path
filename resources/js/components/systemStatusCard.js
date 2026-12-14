import { fetchHealth } from '../api/endpoints/health.js';
import { isMockEnabled } from '../api/client.js';

export function systemStatusCard() {
    return {
        state: 'loading', // 'loading' | 'ready' | 'error'
        health: null,
        errorMessage: '',
        mockMode: isMockEnabled(),

        async init() {
            await this.check();
        },

        async check() {
            this.state = 'loading';
            this.errorMessage = '';

            try {
                const response = await fetchHealth();
                this.health = response?.data ?? null;
                this.state = 'ready';
            } catch (error) {
                this.errorMessage = error?.message ?? 'ไม่สามารถตรวจสอบสถานะ API ได้';
                this.state = 'error';
            }
        },
    };
}
