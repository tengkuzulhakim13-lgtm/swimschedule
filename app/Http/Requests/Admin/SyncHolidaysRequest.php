<?php

namespace App\Http\Requests\Admin;

use App\Models\PublicHoliday;
use Illuminate\Foundation\Http\FormRequest;

/** The Sync button on the public holidays page (J7): admin only, no fields (this year and next). */
class SyncHolidaysRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('sync', PublicHoliday::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [];
    }
}
