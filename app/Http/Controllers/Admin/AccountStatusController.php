<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Admin\AccountStatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Deactivate an active instructor or member, or activate an inactive one again (F4). Never the admin. */
class AccountStatusController extends Controller
{
    public function __construct(private readonly AccountStatusService $accounts) {}

    public function deactivate(User $user): RedirectResponse
    {
        Gate::authorize('deactivate', $user);
        $this->accounts->deactivate($user);

        return back()->with('status', __(':name was deactivated and can no longer log in.', ['name' => $user->username]));
    }

    public function activate(User $user): RedirectResponse
    {
        Gate::authorize('activate', $user);
        $this->accounts->activate($user);

        return back()->with('status', __(':name is active again.', ['name' => $user->username]));
    }
}
