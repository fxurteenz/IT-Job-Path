import { fetchCurrentUser, logout as logoutRequest } from '../api/endpoints/auth.js';
import { setFlash } from '../utils/flash.js';

export function createAuthStore() {
    return {
        user: null,
        loading: false,
        loaded: false,
        error: null,
        loggingOut: false,

        async load() {
            if (this.loading) {
                return;
            }

            this.loading = true;
            this.error = null;
            try {
                const response = await fetchCurrentUser();
                this.user = response?.data ?? null;
            } catch (error) {
                this.user = null;
                this.error = error;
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
            this.error = null;
            this.loaded = true;
        },

        /**
         * @param {string} redirectTo URL หน้าที่จะพาไปหลังออกจากระบบ (ปกติคือหน้า Login)
         */
        async logout(redirectTo = '/login') {
            if (this.loggingOut) {
                return;
            }

            this.loggingOut = true;
            try {
                const response = await logoutRequest();
                setFlash({
                    message: response?.message ?? 'ออกจากระบบเรียบร้อยแล้ว',
                    variant: 'success',
                });
            } catch (error) {
                // 401 = Session หมดอายุไปแล้ว ถือว่าออกจากระบบแล้ว ให้พาไปหน้า Login ตามปกติ
                if (error?.status !== 401) {
                    this.loggingOut = false;
                    window.Alpine?.store('toast')?.show({
                        message: error?.message ?? 'ไม่สามารถออกจากระบบได้ กรุณาลองใหม่อีกครั้ง',
                        variant: 'danger',
                    });

                    return;
                }
            }

            this.clear();
            window.location.assign(redirectTo);
        },
    };
}
