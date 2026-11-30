<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use App\Services\Member\MemberSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** My schedule and its print view: ?tab=upcoming|past|cancelled (default upcoming). */
class ScheduleRequest extends FormRequest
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
            'tab' => ['nullable', Rule::in(MemberSchedule::TABS)],
        ];
    }

    public function tab(): string
    {
        return $this->validated('tab') ?? 'upcoming';
    }
}
