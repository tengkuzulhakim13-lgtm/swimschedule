<?php

namespace App\Http\Requests\Admin;

use App\Models\Package;
use App\Rules\UniqueName;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Add or edit a package: a unique name (any case), a fee in ringgit (decimal(8,2), not
 * negative), the number of classes (at least 1, default 10) and the difficulty (a skill level).
 */
class PackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $package = $this->route('package');

        return $package instanceof Package
            ? $this->user()->can('update', $package)
            : $this->user()->can('create', Package::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', new UniqueName('packages', $this->route('package')?->id)],
            'fee' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:999999.99'],
            'total_classes' => ['required', 'integer', 'min:1', 'max:100'],
            'skill_level_id' => ['required', 'integer', 'exists:skill_levels,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fee.min' => 'The fee cannot be negative.',
            'fee.decimal' => 'Enter the fee in ringgit with at most 2 decimal places.',
            'total_classes.min' => 'A package needs at least 1 class.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['total_classes' => 'number of classes', 'skill_level_id' => 'difficulty'];
    }
}
