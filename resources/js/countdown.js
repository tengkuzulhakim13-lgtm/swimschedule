/**
 * A seconds countdown shown as mm:ss (OTP expiry, resend wait). The server sends the
 * real number of seconds left; this only counts it down on screen.
 * Usage: <p x-data="countdown(60)"><span x-text="label"></span></p>
 */
export default function registerCountdown(Alpine) {
    Alpine.data('countdown', (seconds) => ({
        left: Math.max(0, Number(seconds) || 0),
        timer: null,

        init() {
            this.timer = setInterval(() => {
                this.left = Math.max(0, this.left - 1);

                if (this.left === 0) {
                    clearInterval(this.timer);
                }
            }, 1000);
        },

        destroy() {
            clearInterval(this.timer);
        },

        get label() {
            const minutes = String(Math.floor(this.left / 60)).padStart(2, '0');
            const secs = String(this.left % 60).padStart(2, '0');

            return `${minutes}:${secs}`;
        },
    }));
}
