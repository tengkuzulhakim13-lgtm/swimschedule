<?php

namespace App\Http\Requests\Admin;

use App\Models\Certification;
use Illuminate\Foundation\Http\FormRequest;

/** Add or edit an instructor's certification: the expiry date must be after the issue date. */
class CertificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $certification = $this->route('certification');

        return $certification instanceof Certification
            ? $this->user()->can('update', $certification)
            : $this->user()->can('create', Certification::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'issued_date' => ['required', 'date'],
            'expiry_date' => ['required', 'date', 'after:issued_date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'expiry_date.after' => 'The expiry date must be after the issue date.',
        ];
    }
}
