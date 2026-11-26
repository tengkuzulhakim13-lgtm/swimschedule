<?php

namespace App\Http\Requests\Admin;

use App\Models\Pool;
use App\Rules\UniqueName;
use Illuminate\Foundation\Http\FormRequest;

/** Add or edit a pool: a unique name (any case) and at least one lane. */
class PoolRequest extends FormRequest
{
    public function authorize(): bool
    {
        $pool = $this->route('pool');

        return $pool instanceof Pool
            ? $this->user()->can('update', $pool)
            : $this->user()->can('create', Pool::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', new UniqueName('pools', $this->route('pool')?->id)],
            'lane_count' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }
}
