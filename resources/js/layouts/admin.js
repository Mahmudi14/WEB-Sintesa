export default function adminLayout() {
    return {
        desktop: window.matchMedia("(min-width: 900px)").matches,

        collapsed: false,

        mobileOpen: false,

        storageKey: "sintesa-admin-sidebar-collapsed",

        init() {
            try {
                this.collapsed =
                    localStorage.getItem(this.storageKey) === "true";
            } catch {
                this.collapsed = false;
            }
        },

        updateViewport() {
            const isDesktop = window.matchMedia("(min-width: 900px)").matches;

            if (isDesktop !== this.desktop) {
                this.mobileOpen = false;
            }

            this.desktop = isDesktop;
        },

        toggle() {
            if (this.desktop) {
                this.collapsed = !this.collapsed;

                try {
                    localStorage.setItem(
                        this.storageKey,
                        String(this.collapsed),
                    );
                } catch {
                    // Sidebar tetap berfungsi tanpa localStorage.
                }

                return;
            }

            if (this.mobileOpen) {
                this.closeMobile();
                return;
            }

            this.mobileOpen = true;

            this.$nextTick(() => {
                this.$refs.adminClose?.focus();
            });
        },

        closeMobile() {
            this.mobileOpen = false;

            this.$nextTick(() => {
                this.$refs.adminToggle?.focus();
            });
        },
    };
}
