<?php

namespace App\Http\Requests\Member;

use App\Enums\PaymentChoice;
use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Booking step 3 "Confirm booking": Pay now or Pay later. The swimmer and classes come from the session. */
class ConfirmBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Swimmer::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_choice' => ['required', Rule::enum(PaymentChoice::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_choice.required' => 'Choose Pay now or Pay later.',
            'payment_choice.enum' => 'Choose Pay now or Pay later.',
        ];
    }

    public function choice(): PaymentChoice
    {
        return PaymentChoice::from($this->validated('payment_choice'));
    }
}
