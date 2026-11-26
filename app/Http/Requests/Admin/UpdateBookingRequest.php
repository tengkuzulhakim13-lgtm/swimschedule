<?php

namespace App\Http\Requests\Admin;

use App\Enums\BookingStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Admin booking edit (F12): the status (pending or confirmed; cancelling is its own action)
 * and the class the booking is on. Seats and the class status are checked by BookingMover.
 */
class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('booking'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in([BookingStatus::Pending->value, BookingStatus::Confirmed->value])],
            'class_session_id' => ['required', 'integer', 'exists:class_sessions,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['class_session_id' => 'class'];
    }
}
