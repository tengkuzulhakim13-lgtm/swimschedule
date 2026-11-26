<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/** Booking step 1 "Continue": one of the member's own swimmers (another member's is 403) and a package. */
class ChoosePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $swimmer = ctype_digit((string) $this->input('swimmer_id')) ? Swimmer::find($this->input('swimmer_id')) : null;

        return $this->user()->can('viewAny', Swimmer::class)
            && ($swimmer === null || $this->user()->can('book', $swimmer));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'swimmer_id' => ['required', 'integer', 'exists:swimmers,id'],
            'package_id' => ['required', 'integer', 'exists:packages,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'swimmer_id.required' => 'Choose the swimmer you are booking for.',
            'package_id.required' => 'Choose a package to continue.',
            'package_id.exists' => 'Choose one of the packages shown.',
        ];
    }
}
