<?php

namespace App\Http\Requests\Admin;

use App\Enums\AnnouncementAudience;
use App\Models\Announcement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Publish or edit an announcement: title, plain-text message, optional event date and audience. */
class AnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        $announcement = $this->route('announcement');

        return $announcement instanceof Announcement
            ? $this->user()->can('update', $announcement)
            : $this->user()->can('create', Announcement::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'event_date' => ['nullable', 'date_format:Y-m-d'],
            'audience' => ['required', 'string', Rule::enum(AnnouncementAudience::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['event_date' => 'event date'];
    }
}
