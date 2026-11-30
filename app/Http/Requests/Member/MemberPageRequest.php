<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/** A member page that takes no input (Payments, pay by transfer, certificates): a member with a profile. Every query is scoped to their own swimmers. */
class MemberPageRequest extends FormRequest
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
