<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UpdateProfileRequest;
use App\Services\Profile\PersonName;
use App\Services\Profile\ProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Profile page (Figma 08) for every role; it only ever shows and edits the signed-in user. */
class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user();
        $profile = $user->roleProfile();
        [$firstName, $lastName] = PersonName::split($profile?->full_name);

        return view('profile.show', [
            'user' => $user,
            'profile' => $profile,
            'firstName' => $firstName,
            'lastName' => $lastName,
        ]);
    }

    public function update(UpdateProfileRequest $request, ProfileService $profiles): RedirectResponse
    {
        $profiles->updateDetails($request->user(), $request->validated());

        return redirect()->route('profile.show')->with('status', __('Your profile has been saved.'));
    }
}
