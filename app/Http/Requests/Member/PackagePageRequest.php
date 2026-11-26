<?php

namespace App\Http\Requests\Member;

use App\Models\Swimmer;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Booking step 1 page. "?swimmer=id" (from a swimmer card's Book class button) only
 * pre-selects the swimmer, and only one of the member's own: another member's swimmer is 403.
 */
class PackagePageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $swimmer = $this->preselected();

        return $this->user()->can('viewAny', Swimmer::class)
            && ($swimmer === null || $this->user()->can('book', $swimmer));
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
    public function preselected(): ?Swimmer
    {
        $id = $this->query('swimmer');

        return filled($id) && ctype_digit((string) $id) ? Swimmer::findOrFail($id) : null;
    }
}
