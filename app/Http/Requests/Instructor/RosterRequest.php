<?php

namespace App\Http\Requests\Instructor;

use App\Enums\Role;
use App\Models\ClassSession;
use Illuminate\Foundation\Http\FormRequest;

/** Class roster: the chosen session (?session=id). The policy then checks it is the instructor's own. */
class RosterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->role === Role::Instructor;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'session' => ['nullable', 'integer'],
        ];
    }

    /** The chosen session, or null; 404 when the id does not exist. */
    public function chosenSession(): ?ClassSession
    {
        $id = $this->validated('session');

        return $id === null ? null : ClassSession::findOrFail($id);
    }
}
