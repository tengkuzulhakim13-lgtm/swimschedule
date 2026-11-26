<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Models\User;

/**
 * The admin edits an instructor's or member's details (F4): the same fields and rules as
 * the profile page. Role, status and username are not accepted, so no account can be made
 * an admin here; the policy refuses the admin account itself.
 */
class UpdateUserRequest extends UpdateProfileRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->subject());
    }

    public function subject(): User
    {
        return $this->route('user');
    }
}
