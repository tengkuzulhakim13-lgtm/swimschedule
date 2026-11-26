/**
 * Live password checklist on sign-up (and later reset): ticks each rule as the user types.
 * The server (Password::defaults() in AppServiceProvider) stays the authority.
 * Usage: <div x-data="passwordRules"> <input x-model="password"> ... </div>
 */
export default function registerPasswordRules(Alpine) {
    Alpine.data('passwordRules', () => ({
        password: '',

        get rules() {
            const value = this.password;

            return [
                { label: 'At least 8 characters', met: value.length >= 8 },
                { label: 'Upper and lower case letters', met: /[a-z]/.test(value) && /[A-Z]/.test(value) },
                { label: 'A number', met: /\d/.test(value) },
                { label: 'A symbol', met: /[^A-Za-z0-9]/.test(value) },
            ];
        },
    }));
}
