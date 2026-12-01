<?php

namespace App\Http\Requests\Profile;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Unlink Telegram on the profile page (an approved addition). The current password is required, so
 * someone at an unlocked screen cannot silently stop or re-route the login codes. The field has its own
 * name (not current_password) so its error never shows on the Change password form of the same page.
 */
class UnlinkTelegramRequest extends FormRequest
{
    // unlink_password is never put back into the session: see dontFlash in bootstrap/app.php.

    /** The route only ever affects the signed-in user. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'unlink_password' => ['required', 'string', 'current_password'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'unlink_password.required' => 'Enter your current password to unlink Telegram.',
            'unlink_password.current_password' => 'Your current password is not right.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['unlink_password' => 'current password'];
    }
}
