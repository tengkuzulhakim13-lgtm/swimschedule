<?php

namespace App\Http\Requests\Admin;

use App\Enums\InstructorStatus;
use App\Models\ClassSession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Create or edit a class session (F10): skill level, an active instructor, pool, date,
 * start and end time (end after start) and a capacity above zero. The overlap check for
 * the same instructor or pool comes later (Phase I).
 */
class ClassSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $session = $this->route('session');

        return $session instanceof ClassSession
            ? $this->user()->can('update', $session)
            : $this->user()->can('create', ClassSession::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'skill_level_id' => ['required', 'integer', 'exists:skill_levels,id'],
            'instructor_id' => ['required', 'integer', Rule::exists('instructors', 'id')->where('status', InstructorStatus::Active->value)],
            'pool_id' => ['required', 'integer', 'exists:pools,id'],
            'session_date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'instructor_id.exists' => 'Choose an active instructor.',
            'end_time.after' => 'The end time must be after the start time.',
            'capacity.min' => 'The capacity must be above zero.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['skill_level_id' => 'skill level', 'instructor_id' => 'instructor', 'pool_id' => 'pool', 'session_date' => 'date'];
    }

    /** The edit form shows times as HH:MM; accept HH:MM:SS from older pages too. */
    protected function prepareForValidation(): void
    {
        foreach (['start_time', 'end_time'] as $field) {
            if (is_string($this->input($field)) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $this->input($field))) {
                $this->merge([$field => substr($this->input($field), 0, 5)]);
            }
        }
    }
}
