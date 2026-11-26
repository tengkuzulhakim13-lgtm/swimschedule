<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add or edit a swimmer: name, date of birth (not in the future), skill level and the
 * account's emergency contact. The swimmer always belongs to the signed-in member.
 */
class SwimmerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $swimmer = $this->route('swimmer');

        return $swimmer instanceof Swimmer
            ? $this->user()->can('update', $swimmer)
            : $this->user()->can('create', Swimmer::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after:1900-01-01'],
            'skill_level_id' => ['required', 'integer', 'exists:skill_levels,id'],
            'emergency_contact' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'date_of_birth.before_or_equal' => 'The date of birth cannot be in the future.',
            'emergency_contact.regex' => 'Enter a phone number (digits, spaces, +, - and brackets only).',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['full_name' => 'full name', 'skill_level_id' => 'skill level'];
    }
}
