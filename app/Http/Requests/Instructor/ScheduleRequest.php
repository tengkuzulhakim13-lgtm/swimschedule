<?php

namespace App\Http\Requests\Instructor;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** My schedule: the view chip (week, month or list; default week) and a day inside the period (?date=YYYY-MM-DD, default today). */
class ScheduleRequest extends FormRequest
{
    public const VIEWS = ['week', 'month', 'list'];

    public function authorize(): bool
    {
        return $this->user()->role === Role::Instructor;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'view' => ['nullable', 'string', Rule::in(self::VIEWS)],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    public function view(): string
    {
        return $this->validated('view') ?? 'week';
    }

    public function day(): Carbon
    {
        return Carbon::parse($this->validated('date') ?? today()->toDateString())->startOfDay();
    }
}
