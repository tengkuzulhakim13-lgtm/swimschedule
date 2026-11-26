<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/** Select or Remove one class in booking step 2. Which classes may be chosen is decided by SessionSelection. */
class SelectSessionRequest extends FormRequest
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
            'session_id' => ['required', 'integer'],
        ];
    }
}
