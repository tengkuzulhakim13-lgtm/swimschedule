/**
 * Six-box code entry on the OTP page: moves to the next box after a digit, back on
 * Backspace, and spreads a pasted code over the boxes. Without JS the boxes still work.
 * Usage: <form x-data="otpInput"> <input x-ref="digit0" ...> ... </form>
 */
export default function registerOtpInput(Alpine) {
    Alpine.data('otpInput', () => ({
        next(event, index) {
            const box = event.target;
            box.value = box.value.replace(/\D/g, '').slice(-1);

            if (box.value && index < 5) {
                this.$refs[`digit${index + 1}`].focus();
            }
        },

        previous(event, index) {
            if (!event.target.value && index > 0) {
                this.$refs[`digit${index - 1}`].focus();
            }
        },

        paste(event) {
            const digits = (event.clipboardData?.getData('text') ?? '').replace(/\D/g, '').slice(0, 6);

            if (!digits) {
                return;
            }

            event.preventDefault();
            [...digits].forEach((digit, i) => {
                this.$refs[`digit${i}`].value = digit;
            });
            this.$refs[`digit${Math.min(digits.length, 5)}`].focus();
        },
    }));
}
