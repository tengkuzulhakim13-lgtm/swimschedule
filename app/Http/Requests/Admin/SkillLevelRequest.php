<?php

namespace App\Http\Requests\Admin;

use App\Models\SkillLevel;
use App\Rules\UniqueName;
use Illuminate\Foundation\Http\FormRequest;

/** Add or edit a skill level: a unique name (any case) and an optional description. */
class SkillLevelRequest extends FormRequest
{
    public function authorize(): bool
    {
        $level = $this->route('skillLevel');

        return $level instanceof SkillLevel
            ? $this->user()->can('update', $level)
            : $this->user()->can('create', SkillLevel::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', new UniqueName('skill_levels', $this->route('skillLevel')?->id)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }
}
