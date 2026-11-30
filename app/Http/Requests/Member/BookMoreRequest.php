<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

/** Start booking more classes for the {enrolment} in the route (H11): EnrolmentPolicy::bookMore, otherwise 403. */
class BookMoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('bookMore', $this->route('enrolment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }
}
