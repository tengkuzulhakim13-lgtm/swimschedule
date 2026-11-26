<?php

namespace App\Http\Requests\Profile;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Personal information on the profile page (Figma 08). Only these fields are accepted:
 * role, status and username are not in the rules, so they never reach the service.
 * Instructors also edit their bio, members their emergency contact.
 */
class UpdateProfileRequest extends FormRequest
{
    /** The route only ever edits the signed-in user. */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9][0-9\s-]{7,14}$/'],
            ...$this->roleRules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.regex' => 'Enter a phone number such as 012-3456789.',
            'email.unique' => 'Another account already uses this email.',
        ];
    }

    /** @return array<string, list<string>> */
    private function roleRules(): array
    {
        return match ($this->user()->role) {
            Role::Instructor => ['bio' => ['nullable', 'string', 'max:1000']],
            Role::Member => ['emergency_contact' => ['nullable', 'string', 'max:255']],
            default => [],
        };
    }
}
