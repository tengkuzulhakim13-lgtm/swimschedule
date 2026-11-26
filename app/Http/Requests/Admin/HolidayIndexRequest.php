<?php

namespace App\Http\Requests\Admin;

use App\Models\PublicHoliday;
use Illuminate\Foundation\Http\FormRequest;

/** Public holidays page: the year chip (?year=2026, default this year). */
class HolidayIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', PublicHoliday::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year' => ['nullable', 'integer', 'between:2000,2100'],
        ];
    }

    public function year(): int
    {
        return (int) ($this->validated('year') ?? now()->year);
    }
}
