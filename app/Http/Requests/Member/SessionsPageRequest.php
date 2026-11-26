<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/** Booking step 2 filters: pool, date and start time (all optional). The swimmer and package come from the session. */
class SessionsPageRequest extends FormRequest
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
            'pool' => ['nullable', 'integer', 'exists:pools,id'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'time' => ['nullable', 'date_format:H:i'],
        ];
    }

    /** @return array{pool: ?int, date: ?string, time: ?string} */
    public function filters(): array
    {
        $valid = $this->validated();

        return [
            'pool' => isset($valid['pool']) ? (int) $valid['pool'] : null,
            'date' => $valid['date'] ?? null,
            'time' => $valid['time'] ?? null,
        ];
    }
}
