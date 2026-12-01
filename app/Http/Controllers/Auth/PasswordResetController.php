<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SendResetCodeRequest;
use App\Services\Auth\PasswordResetService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Forgot / reset password (Figma 07). The answers never show whether an email has an
 * account; the email is kept in the session between the two forms, never in the URL.
 */
class PasswordResetController extends Controller
{
    private const EMAIL_KEY = 'password_reset.email';

    public function __construct(private readonly PasswordResetService $resets) {}

    public function create(): View
    {
        return view('auth.reset-password', ['email' => session(self::EMAIL_KEY)]);
    }

    public function sendCode(SendResetCodeRequest $request): RedirectResponse
    {
        $email = $request->validated('email');
        $sent = $this->resets->sendCode($email);
        session([self::EMAIL_KEY => $email]);

        if (! $sent) {
            return redirect()->route('password.request')
                ->withErrors(['email' => __('We could not send the code to Telegram just now. Please try again in a moment with Send code to Telegram.')]);
        }

        return redirect()->route('password.request')
            ->with('status', __('If an account with this email has Telegram linked, we sent a 6-digit code to it.'));
    }

    public function update(ResetPasswordRequest $request): RedirectResponse
    {
        $email = session(self::EMAIL_KEY);

        if ($email === null) {
            return back()->withErrors(['code' => __('Enter your email and request a code first.')]);
        }

        if (! $this->resets->reset($email, $request->validated('code'), $request->validated('password'))) {
            return back()->withErrors(['code' => __('That code is not right or is no longer valid. Request a new code.')]);
        }

        session()->forget(self::EMAIL_KEY);

        return redirect()->route('login')->with('status', __('Your password has been changed. Log in with your new password.'));
    }
}
