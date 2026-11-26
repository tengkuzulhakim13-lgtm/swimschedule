<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\UserHasHistory;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Http\Requests\Admin\UserIndexRequest;
use App\Models\User;
use App\Services\Admin\UserDeletionService;
use App\Services\Admin\UserDirectory;
use App\Services\Profile\PersonName;
use App\Services\Profile\ProfileService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** User management (Figma A1): list, edit and delete instructors and members, never the admin. */
class UserController extends Controller
{
    public function index(UserIndexRequest $request, UserDirectory $directory): View
    {
        return view('admin.users.index', [
            'users' => $directory->search($request->validated()),
            'pendingCount' => $directory->pendingCount(),
            'role' => $request->validated('role'),
            'search' => $request->validated('search'),
        ]);
    }

    public function edit(User $user): View
    {
        Gate::authorize('update', $user);
        [$firstName, $lastName] = PersonName::split($user->roleProfile()?->full_name);

        return view('admin.users.edit', [
            'user' => $user,
            'profile' => $user->roleProfile(),
            'firstName' => $firstName,
            'lastName' => $lastName,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user, ProfileService $profiles): RedirectResponse
    {
        $profiles->updateDetails($user, $request->validated());

        return redirect()->route('admin.users.index')->with('status', __(':name was saved.', ['name' => $user->username]));
    }

    public function destroy(User $user, UserDeletionService $deletions): RedirectResponse
    {
        Gate::authorize('delete', $user);

        try {
            $deletions->delete($user);
        } catch (UserHasHistory) {
            return back()->with('error', __(':name has classes, bookings, payments or certificates on record, so the account cannot be deleted. Deactivate it instead.', ['name' => $user->username]));
        }

        return redirect()->route('admin.users.index')->with('status', __(':name was deleted.', ['name' => $user->username]));
    }
}
