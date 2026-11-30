/**
 * Alpine `confirmDialog` (I4): the one confirmation dialog for destructive actions (<x-confirm-action>).
 * show() remembers the focused element and moves focus to Cancel; Escape, Cancel or a click outside close it
 * and give focus back; Tab and Shift+Tab stay inside the dialog while it is open. Nothing is sent unless the
 * confirm button (a real submit button) is pressed.
 */
const FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';

export default function registerConfirmDialog(Alpine) {
    Alpine.data('confirmDialog', () => ({
        open: false,
        returnTo: null,

        show() {
            this.returnTo = document.activeElement;
            this.open = true;
            this.$nextTick(() => this.$refs.cancel?.focus());
        },

        close() {
            if (!this.open) {
                return;
            }

            this.open = false;
            this.$nextTick(() => this.returnTo?.focus());
        },

        trap(event) {
            const items = [...this.$refs.panel.querySelectorAll(FOCUSABLE)];

            if (items.length === 0) {
                return;
            }

            const first = items[0];
            const last = items[items.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    }));
}
