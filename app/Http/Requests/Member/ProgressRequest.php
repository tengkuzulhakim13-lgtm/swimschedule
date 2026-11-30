<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Progress and attendance page (H8). "?swimmer=id" picks the swimmer chip: only one of the
 * member's own swimmers (another member's is 403, an unknown id 404); default: the first own swimmer.
 */
class ProgressRequest extends FormRequest
{
    public function authorize(): bool
    {
        $swimmer = $this->chosen();

        return $this->user()->can('viewAny', Swimmer::class)
            && ($swimmer === null || $this->user()->can('view', $swimmer));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'swimmer' => ['nullable', 'integer'],
        ];
    }

    /** The swimmer named in the URL, or null; 404 when the id does not exist. */
    public function chosen(): ?Swimmer
    {
        $id = $this->query('swimmer');

        return filled($id) && ctype_digit((string) $id) ? Swimmer::findOrFail($id) : null;
    }
}
