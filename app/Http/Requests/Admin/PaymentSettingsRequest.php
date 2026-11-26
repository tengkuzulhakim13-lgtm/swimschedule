<?php

namespace App\Http\Requests\Admin;

use App\Models\PaymentSetting;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Payment details: account name, bank, account number (digits, spaces and dashes, 6 to 30
 * characters), optional instructions and an optional QR image (jpg or png by its real content,
 * at most 2 MB).
 */
class PaymentSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', PaymentSetting::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'account_name' => ['required', 'string', 'max:100'],
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'regex:/^(?=.*\d)[0-9 -]{6,30}$/'],
            'instructions' => ['nullable', 'string', 'max:1000'],
            'qr_image' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'account_number.regex' => 'Use 6 to 30 digits; spaces and dashes are allowed.',
            'qr_image.mimes' => 'The QR image must be a JPG or PNG picture.',
            'qr_image.max' => 'The QR image must be 2 MB or smaller.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['qr_image' => 'QR image'];
    }
}
