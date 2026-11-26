<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Sign-up form (Figma 05). The role can only be instructor or member ("User");
 * admin and any other value are rejected (one-admin rule).
 */
class RegisterRequest extends FormRequest
{
    /** Roles a person may choose when signing up: form value => label. */
    public const ROLES = ['instructor' => 'Instructor', 'member' => 'User'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9][0-9\s-]{7,14}$/'],
            'role' => ['required', 'string', Rule::in(array_keys(self::ROLES))],
            'password' => ['required', 'string', 'confirmed', Password::defaults()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'role.in' => 'Choose Instructor or User.',
            'phone.regex' => 'Enter a phone number such as 012-3456789.',
            'email.unique' => 'An account with this email already exists. Try logging in.',
        ];
    }
}
