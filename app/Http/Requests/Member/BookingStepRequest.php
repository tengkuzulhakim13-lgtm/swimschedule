<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/** Opening a booking step that takes no input (step 3): a member with a profile. */
class BookingStepRequest extends FormRequest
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
        return [];
    }
}
