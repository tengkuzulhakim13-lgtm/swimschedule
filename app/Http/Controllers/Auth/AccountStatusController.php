<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** "Waiting for approval" and "Your account is inactive" pages; each shows only for its own status. */
class AccountStatusController extends Controller
{
    public function pending(Request $request): View|RedirectResponse
    {
        return $this->show($request, UserStatus::Pending, 'Waiting for approval',
            'Your account is set up and your Telegram is linked. The club admin still needs to approve it. You can use SwimSchedule as soon as that is done.');
    }

    public function inactive(Request $request): View|RedirectResponse
    {
        return $this->show($request, UserStatus::Inactive, 'Your account is inactive',
            'This account has been switched off by the club admin, so it cannot open any pages. Please contact the club if you think this is a mistake.');
    }

    private function show(Request $request, UserStatus $status, string $heading, string $message): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->status !== $status) {
            return redirect()->route(match ($user->status) {
                UserStatus::Active => 'dashboard',
                UserStatus::Pending => 'account.pending',
                UserStatus::Inactive => 'account.inactive',
            });
        }

        return view('auth.account-status', compact('user', 'heading', 'message'));
    }
}
