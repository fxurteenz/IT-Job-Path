import { fetchCurrentUser } from '../api/endpoints/auth.js';

export function createAuthStore() {
    return {
        user: null,
        loading: false,
        loaded: false,

        async load() {
            if (this.loading) {
                return;
            }

            this.loading = true;
            try {
                const response = await fetchCurrentUser();
                this.user = response?.data ?? null;
            } catch {
                this.user = null;
            } finally {
                this.loading = false;
                this.loaded = true;
            }
        },

        hasRole(role) {
            return this.user?.role?.value === role;
        },

        clear() {
            this.user = null;
            this.loaded = true;
        },
    };
}
