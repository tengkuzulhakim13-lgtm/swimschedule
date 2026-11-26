<?php

namespace App\Http\Requests\Instructor;

use Illuminate\Foundation\Http\FormRequest;

/** Pass or Not passed on a final test booking; only the assigned instructor (or the admin), once the class has started. */
class TestResultRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('markAttendance', $this->route('booking')->classSession);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'result' => ['required', 'string', 'in:passed,not_passed'],
        ];
    }
}
