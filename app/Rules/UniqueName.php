<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\DB;

/**
 * The "name" column of a class setup table must be unique ignoring upper and lower case
 * ("pool a" clashes with "Pool A"). Optionally ignores the row being edited.
 */
class UniqueName implements ValidationRule
{
    public function __construct(private readonly string $table, private readonly ?int $ignoreId = null) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $taken = DB::table($this->table)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower(trim((string) $value))])
            ->when($this->ignoreId !== null, fn ($query) => $query->where('id', '!=', $this->ignoreId))
            ->exists();

        if ($taken) {
            $fail('This name is already used.');
        }
    }
}
