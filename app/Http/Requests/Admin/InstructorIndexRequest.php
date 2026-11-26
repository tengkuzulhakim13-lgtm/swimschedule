<?php

namespace App\Http\Requests\Admin;

use App\Models\Instructor;
use Illuminate\Foundation\Http\FormRequest;

/** The Instructors page: which instructor the detail panel shows (?instructor=id). */
class InstructorIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Instructor::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'instructor' => ['nullable', 'integer', 'exists:instructors,id'],
        ];
    }
}
