<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\AccountStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Approve or reject a pending registration (F3). The policy refuses the admin and non-pending accounts. */
class RegistrationReviewController extends Controller
{
    public function __construct(private readonly AccountStatusService $accounts) {}

    public function approve(User $user): RedirectResponse
    {
        Gate::authorize('review', $user);
        $this->accounts->approve($user);

        return back()->with('status', __(':name is approved and can now log in.', ['name' => $user->username]));
    }

    public function reject(User $user): RedirectResponse
    {
        Gate::authorize('review', $user);
        $this->accounts->reject($user);

        return back()->with('status', __(':name was rejected and cannot log in.', ['name' => $user->username]));
    }
}
