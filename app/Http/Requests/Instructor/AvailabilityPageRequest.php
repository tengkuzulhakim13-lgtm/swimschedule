<?php

namespace App\Http\Requests\Instructor;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/** The availability page: the month shown (?month=YYYY-MM) and the chosen day (?date=YYYY-MM-DD). */
class AvailabilityPageRequest extends FormRequest
{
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
            'month' => ['nullable', 'date_format:Y-m'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** The chosen day: ?date, else today when the month is this month, else the month's first day. */
    public function day(): Carbon
    {
        if ($this->validated('date')) {
            return Carbon::parse($this->validated('date'));
        }

        $month = $this->month();

        return $month->isSameMonth(today()) ? today() : $month;
    }

    public function month(): Carbon
    {
        $month = $this->validated('month') ?? ($this->validated('date') ? substr($this->validated('date'), 0, 7) : null);

        return ($month ? Carbon::createFromFormat('Y-m', $month) : today())->startOfMonth()->startOfDay();
    }
}
