export default function sidebar() {
    return {
        collapsed: false, mobileOpen: false, desktop: true,
        init() {
            this.resize();
            try { this.collapsed = localStorage.getItem('sintesa-sidebar') === 'true'; } catch (_) {}
        },
        resize() {
            this.desktop = window.matchMedia('(min-width: 900px)').matches;
            if (this.desktop) this.mobileOpen = false;
        },
        toggle() {
            if (!this.desktop) { this.mobileOpen = !this.mobileOpen; return; }
            this.collapsed = !this.collapsed;
            try { localStorage.setItem('sintesa-sidebar', String(this.collapsed)); } catch (_) {}
        },
    };
}
