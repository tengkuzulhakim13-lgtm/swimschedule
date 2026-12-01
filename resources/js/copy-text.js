/**
 * Alpine `copyText`: a small Copy button next to a bank detail (Pay by bank transfer). Copies the given text
 * to the clipboard and shows "Copied" for two seconds; a screen reader hears the change (aria-live on the
 * label). If the browser blocks the clipboard, the button says "Select and copy" so the person copies by hand.
 * Usage: <x-copy-button text="SS-000123" label="reference" />
 */
export default function registerCopyText(Alpine) {
    Alpine.data('copyText', (text) => ({
        state: 'idle',

        async copy() {
            try {
                await navigator.clipboard.writeText(text);
                this.state = 'copied';
            } catch {
                this.state = 'failed';
            }

            setTimeout(() => (this.state = 'idle'), 2000);
        },
    }));
}
