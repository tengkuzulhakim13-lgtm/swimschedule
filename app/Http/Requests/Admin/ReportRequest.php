<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/** Reports filters: the month (?month=YYYY-MM, default this month) and a skill level (?level=id, default all). */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-admin');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'level' => ['nullable', 'integer', 'exists:skill_levels,id'],
        ];
    }

    public function month(): Carbon
    {
        $month = $this->validated('month');

        return ($month ? Carbon::createFromFormat('Y-m', $month) : now())->startOfMonth()->startOfDay();
    }

    public function level(): ?int
    {
        $level = $this->validated('level');

        return $level === null ? null : (int) $level;
    }
}
