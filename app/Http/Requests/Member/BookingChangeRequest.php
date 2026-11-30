<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Reschedule or cancel one booking (H7): BookingPolicy::change on the {booking} in the route
 * (own swimmer, not cancelled, no attendance, session not cancelled; otherwise 403).
 */
class BookingChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('change', $this->route('booking'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
