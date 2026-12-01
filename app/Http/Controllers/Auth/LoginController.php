<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Exceptions\OtpNotSent;
use App\Exceptions\OtpThrottled;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\Auth\AdminOtpSkip;
use App\Services\Auth\LoginService;
use App\Services\Auth\PendingAccount;
use App\Services\OtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * Login page and the password step. A correct password sends a one-time code (OTP page); only the
 * admin with ADMIN_SKIP_OTP on in the local environment is logged in here without a code.
 */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login, PendingAccount $pending, OtpService $otps, AdminOtpSkip $skip): RedirectResponse
    {
        $user = $login->check($request->validated('login'), $request->validated('password'));

        if ($user === null) {
            return back()
                ->withErrors(['login' => __('These login details do not match our records.')])
                ->onlyInput('login');
        }

        if ($skip->allows($user)) {
            return $this->logInWithoutCode($request, $user);
        }

        $pending->remember($user);

        if ($user->telegram_linked_at === null) {
            return redirect()->route('telegram.link')->with('status', __('Link Telegram before you log in. Your login codes are sent there.'));
        }

        return $this->sendCode($otps, $user);
    }

    /** Local development only (AdminOtpSkip): the admin is logged in as the OTP step would, without a code. */
    private function logInWithoutCode(LoginRequest $request, User $user): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    private function sendCode(OtpService $otps, User $user): RedirectResponse
    {
        try {
            $otps->issue($user, OtpPurpose::Login);
        } catch (OtpThrottled $wait) {
            // Too soon for another code: the latest code (if still valid) keeps working.
            return redirect()->route('otp.show')->withErrors(['resend' => $wait->userMessage()]);
        } catch (OtpNotSent $failed) {
            return redirect()->route('otp.show')->withErrors(['resend' => $failed->userMessage()]);
        }

        return redirect()->route('otp.show')->with('status', __('We sent a 6-digit code to your Telegram.'));
    }
}
