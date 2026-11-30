<?php

namespace App\Http\Requests\Member;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Proof of transfer (H10): only for the member's own payment that is unpaid or pay later
 * (PaymentPolicy::uploadProof, otherwise 403). JPG, PNG or PDF by the file's real content
 * (both rules read it with finfo, not the browser's name or type), at most 2 MB.
 */
class UploadProofRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('uploadProof', $this->route('payment'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'mimetypes:image/jpeg,image/png,application/pdf', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'proof.required' => 'Choose the file with your proof of transfer.',
            'proof.mimes' => 'The proof must be a JPG, PNG or PDF file.',
            'proof.mimetypes' => 'The proof must be a JPG, PNG or PDF file.',
            'proof.max' => 'The proof must be 2 MB or smaller.',
        ];
    }
}
