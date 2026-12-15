export default function registerUI(Alpine) {
    let nextId = 0;

    const timers = new Map();
    const approvedForms = new WeakSet();

    Alpine.store("ui", {
        toasts: [],
        alertMessage: null,
        confirmation: null,
        loading: null,
        loadingCount: 0,

        toast(message, type = "success", duration = 4000) {
            if (type !== "success") {
                return this.alert(message, type);
            }

            const id = ++nextId;

            duration = Number.isFinite(duration) ? Math.max(0, duration) : 4000;

            this.toasts.push({
                id,
                message: String(message),
                type: "success",
                duration,
                paused: false,
            });

            if (duration > 0) {
                timers.set(id, {
                    remaining: duration,
                    startedAt: 0,
                    timeout: null,
                    reasons: new Set(),
                });

                this.resume(id);
            }

            return id;
        },

        pause(id, reason = "hover") {
            const timer = timers.get(id);
            const toast = this.toasts.find((item) => item.id === id);

            if (!timer || !toast) return;

            if (!timer.reasons.size) {
                clearTimeout(timer.timeout);

                timer.remaining = Math.max(
                    0,
                    timer.remaining - (performance.now() - timer.startedAt),
                );
            }

            timer.reasons.add(reason);

            toast.paused = true;
        },

        resume(id, reason = "hover") {
            const timer = timers.get(id);
            const toast = this.toasts.find((item) => item.id === id);

            if (!timer || !toast) return;

            timer.reasons.delete(reason);

            if (timer.reasons.size) return;

            clearTimeout(timer.timeout);

            toast.paused = false;

            timer.startedAt = performance.now();

            timer.timeout = setTimeout(() => {
                this.dismiss(id);
            }, timer.remaining);
        },

        dismiss(id) {
            const timer = timers.get(id);

            clearTimeout(timer?.timeout);

            timers.delete(id);

            this.toasts = this.toasts.filter((item) => item.id !== id);
        },

        success(message, duration = 4000) {
            return this.toast(message, "success", duration);
        },

        alert(message, type = "error") {
            const types = ["error", "warning", "info"];

            this.alertMessage = {
                message: String(message),
                type: types.includes(type) ? type : "error",
            };
        },

        clearAlert() {
            this.alertMessage = null;
        },

        error(message) {
            return this.alert(message, "error");
        },

        warning(message) {
            return this.alert(message, "warning");
        },

        info(message) {
            return this.alert(message, "info");
        },

        ask(options = {}) {
            if (this.confirmation || this.loading) {
                return false;
            }

            this.confirmation = {
                type: "warning",
                title: "Konfirmasi tindakan",
                message: "Apakah Anda yakin ingin melanjutkan?",
                confirmText: "Lanjutkan",
                cancelText: "Batal",
                onConfirm: null,
                ...options,
            };

            return true;
        },

        async accept() {
            if (!this.confirmation) return;

            const action = this.confirmation.onConfirm;

            this.confirmation = null;

            try {
                if (typeof action === "function") {
                    await action();
                }
            } catch (error) {
                console.error(error);

                this.error("Tindakan tidak dapat diselesaikan.");
            }
        },

        cancel() {
            this.confirmation = null;
        },

        confirmForm(event, options = {}) {
            const form = event.currentTarget;
            const submitter = event.submitter;

            if (approvedForms.has(form)) return;

            event.preventDefault();

            this.ask({
                ...options,

                onConfirm: () => {
                    if (!form.isConnected) return;

                    approvedForms.add(form);

                    try {
                        if (submitter?.form === form) {
                            form.requestSubmit(submitter);
                        } else {
                            form.requestSubmit();
                        }
                    } finally {
                        approvedForms.delete(form);
                    }
                },
            });
        },

        startLoading(message = "Memproses data...") {
            this.loadingCount++;

            this.loading = {
                message: String(message),
            };
        },

        stopLoading() {
            this.loadingCount = Math.max(0, this.loadingCount - 1);

            if (this.loadingCount === 0) {
                this.loading = null;
            }
        },

        async withLoading(action, message = "Memproses data...") {
            this.startLoading(message);

            try {
                return await action();
            } finally {
                this.stopLoading();
            }
        },
    });
}
