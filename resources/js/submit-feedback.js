/**
 * Submit feedback: a submit button with data-busy-label (<x-button busy-label="Saving…">) is disabled and shows
 * that label once its form is sent, so a slow upload or save cannot be sent twice. It runs after the browser has
 * collected the form data, so the button's own name and value are still sent. Coming back with the Back button
 * (page restored from the cache) puts the original label back. Without JavaScript the form submits as before.
 */
export default function registerSubmitFeedback() {
    document.addEventListener('submit', (event) => {
        const button = event.submitter;

        if (event.defaultPrevented || !button?.dataset.busyLabel) {
            return;
        }

        setTimeout(() => {
            button.dataset.idleLabel = button.textContent;
            button.textContent = button.dataset.busyLabel;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
    });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        document.querySelectorAll('[data-busy-label][aria-busy="true"]').forEach((button) => {
            button.textContent = button.dataset.idleLabel;
            button.disabled = false;
            button.removeAttribute('aria-busy');
        });
    });
}
