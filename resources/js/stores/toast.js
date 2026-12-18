let nextToastId = 1;

export function createToastStore() {
    return {
        items: [],
        liveAnnouncement: '',

        /**
         * @param {{
         *   message: string,
         *   variant?: 'info' | 'success' | 'warning' | 'danger',
         *   action?: { label: string, href: string } | null,
         * }} params action = ลิงก์ให้ผู้ใช้ไปดำเนินการต่อ เช่น { label: 'ไปแก้ไขประกาศ', href: '/employer/job-postings/1/edit' }
         */
        show({ message, variant = 'info', action = null }) {
            const id = nextToastId++;
            this.items.push({ id, message, variant, action });

            if (typeof document !== 'undefined' && typeof document.ariaNotify === 'function') {
                document.ariaNotify(message);
            } else {
                this.liveAnnouncement = '';
                queueMicrotask(() => {
                    this.liveAnnouncement = message;
                });
            }

            return id;
        },

        dismiss(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    };
}
