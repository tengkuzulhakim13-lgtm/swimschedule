<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use App\Services\Auth\PendingAccount;
use App\Services\OtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Login page and the password step. Nobody is logged in here: a correct password sends a one-time code (OTP page). */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login, PendingAccount $pending, OtpService $otps): RedirectResponse
    {
        $user = $login->check($request->validated('login'), $request->validated('password'));

        if ($user === null) {
            return back()
                ->withErrors(['login' => __('These login details do not match our records.')])
                ->onlyInput('login');
        }

        $pending->remember($user);

        if ($user->telegram_linked_at === null) {
            return redirect()->route('telegram.link')->with('status', __('Link Telegram before you log in. Your login codes are sent there.'));
        }

        $otps->issue($user, OtpPurpose::Login);

        return redirect()->route('otp.show')->with('status', __('We sent a 6-digit code to your Telegram.'));
    }
}
