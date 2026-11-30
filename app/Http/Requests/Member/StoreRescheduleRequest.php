<?php

namespace App\Http\Requests\Member;

/** Ask to move a booking to one of the listed classes (H7). Which classes qualify is RescheduleOptions. */
class StoreRescheduleRequest extends BookingChangeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'class_session_id' => ['required', 'integer'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['class_session_id.required' => 'Choose the class you would like instead.'];
    }
}
