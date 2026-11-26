<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Save attendance for one session: per booking id, Present or Absent (or empty), a progress
 * remark and the swimmer's skill level. Only the assigned instructor (or the admin) may.
 */
class SaveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('markAttendance', $this->route('session'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'attendance' => ['nullable', 'array'],
            'attendance.*' => ['nullable', 'string', 'in:present,absent'],
            'remark' => ['nullable', 'array'],
            'remark.*' => ['nullable', 'string', 'max:500'],
            'level' => ['nullable', 'array'],
            'level.*' => ['nullable', 'integer', 'exists:skill_levels,id'],
        ];
    }
}
