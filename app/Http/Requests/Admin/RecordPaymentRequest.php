<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Record or edit a payment (F14): amount in RM (not negative, 2 decimals), method, status and
 * the payment date (required for paid, not in the future). "Waiting for check" is set only by
 * a member's proof upload, so the admin can keep it but not choose it for another payment.
 */
class RecordPaymentRequest extends FormRequest
{
    public const METHODS = ['bank_transfer' => 'Bank transfer', 'cash' => 'Cash'];

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('payment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'method' => ['nullable', 'string', Rule::in(array_keys(self::METHODS))],
            'status' => ['required', 'string', Rule::in(self::statusesFor($this->route('payment')->status))],
            'paid_on' => ['nullable', 'required_if:status,paid', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /** @return list<string> the statuses the admin may choose for a payment now in $current */
    public static function statusesFor(PaymentStatus $current): array
    {
        $statuses = [PaymentStatus::Unpaid->value, PaymentStatus::PayLater->value, PaymentStatus::Paid->value];

        return $current === PaymentStatus::PendingVerification ? [...$statuses, $current->value] : $statuses;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.min' => 'The amount cannot be negative.',
            'paid_on.required_if' => 'Enter the date the payment was received.',
            'paid_on.before_or_equal' => 'The payment date cannot be in the future.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['paid_on' => 'payment date'];
    }
}
