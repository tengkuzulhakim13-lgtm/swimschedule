<?php

namespace App\Http\Requests\Admin;

use App\Models\Booking;
use App\Services\Admin\BookingOverview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** The Bookings page tab chip: all, reschedule or waitlist (default all). */
class BookingIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Booking::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tab' => ['nullable', 'string', Rule::in(BookingOverview::TABS)],
        ];
    }

    public function tab(): string
    {
        return $this->validated('tab') ?? 'all';
    }
}
