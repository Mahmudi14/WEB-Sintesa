export default function dropdown() {
    return {
        open: false,
        showOptions() {
            this.open = true;
            this.$nextTick(() => {
                const menu = this.$refs.options;
                (menu.querySelector('[aria-pressed="true"]') || menu.querySelector('button'))?.focus();
            });
        },
        closeOptions(focus = false) {
            this.open = false;
            if (focus) this.$refs.trigger.focus();
        },
        toggleOptions() { this.open ? this.closeOptions(true) : this.showOptions(); },
        moveFocus(direction) {
            const buttons = [...this.$refs.options.querySelectorAll('button')];
            if (!buttons.length) return;
            const index = buttons.indexOf(document.activeElement);
            const next = direction === 'first' ? 0 : direction === 'last' ? buttons.length - 1 : (index + direction + buttons.length) % buttons.length;
            buttons[next]?.focus();
        },
    };
}
