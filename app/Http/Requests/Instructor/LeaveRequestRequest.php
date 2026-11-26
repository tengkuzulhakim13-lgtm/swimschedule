<?php

namespace App\Http\Requests\Instructor;

use App\Models\LeaveRequest;
use Illuminate\Foundation\Http\FormRequest;

/** A leave request: from date (today or later), to date (not before the from date) and an optional reason. */
class LeaveRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', LeaveRequest::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'end_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'start_date.after_or_equal' => 'Leave can start today at the earliest.',
            'end_date.after_or_equal' => 'The to date cannot be before the from date.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['start_date' => 'from date', 'end_date' => 'to date'];
    }
}
