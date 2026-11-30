/**
 * Browser printing for printable pages (My schedule, H6). No PDF library: the browser's
 * print dialog prints, or saves as PDF; the print-only stylesheet hides the page chrome.
 * Usage: <button x-data="printPage" @click="print()">Print</button>
 *        <main x-data="printPage(true)"> opens the print dialog once the page has loaded.
 */
export default function registerPrintPage(Alpine) {
    Alpine.data('printPage', (auto = false) => ({
        init() {
            if (auto) {
                window.addEventListener('load', () => window.print(), { once: true });
            }
        },

        print() {
            window.print();
        },
    }));
}
