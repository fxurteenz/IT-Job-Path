let nextToastId = 1;

export function createToastStore() {
    return {
        items: [],
        liveAnnouncement: '',

        /**
         * @param {{ message: string, variant?: 'info' | 'success' | 'warning' | 'danger' }} params
         */
        show({ message, variant = 'info' }) {
            const id = nextToastId++;
            this.items.push({ id, message, variant });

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
