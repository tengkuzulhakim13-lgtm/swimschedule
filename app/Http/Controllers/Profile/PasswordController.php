<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdatePasswordRequest;
use App\Services\Profile\ProfileService;
use Illuminate\Http\RedirectResponse;

/** PUT /profile/password: the user stays logged in, on a new session id. */
class PasswordController extends Controller
{
    public function __invoke(UpdatePasswordRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->changePassword($request->user(), $request->validated('password'));
        $request->session()->regenerate();

        return redirect()->route('profile.show')->with('status', __('Your password has been changed.'));
    }
}
