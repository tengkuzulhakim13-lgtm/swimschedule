<?php

namespace App\Http\Requests\Instructor;

use App\Models\Availability;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add or edit an availability slot: a date from today on, a start and end time (end after
 * start) and a quota of swimmers (1 to 50). The slot always belongs to the signed-in instructor.
 */
class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        $availability = $this->route('availability');

        return $availability instanceof Availability
            ? $this->user()->can('update', $availability)
            : $this->user()->can('create', Availability::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'available_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'quota' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'available_date.after_or_equal' => 'Choose today or a later date.',
            'end_time.after' => 'The end time must be after the start time.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['available_date' => 'date'];
    }

    /** The edit form shows HH:MM; accept HH:MM:SS as well. */
    protected function prepareForValidation(): void
    {
        foreach (['start_time', 'end_time'] as $field) {
            if (is_string($this->input($field)) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $this->input($field))) {
                $this->merge([$field => substr($this->input($field), 0, 5)]);
            }
        }
    }
}
