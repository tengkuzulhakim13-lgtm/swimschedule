<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

/** The six code boxes (code[0] .. code[5]) joined into one 6-digit code. */
class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('code');

        if (is_array($code)) {
            $this->merge(['code' => implode('', array_map(fn ($digit) => trim((string) $digit), $code))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'digits:6'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Enter the 6-digit code from Telegram.',
            'code.digits' => 'Enter all 6 digits of the code.',
        ];
    }
}
