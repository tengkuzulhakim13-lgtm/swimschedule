<?php

namespace App\Http\Controllers\Auth;

use App\Enums\OtpPurpose;
use App\Enums\OtpResult;
use App\Exceptions\OtpNotSent;
use App\Exceptions\OtpThrottled;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Models\User;
use App\Services\Auth\PendingAccount;
use App\Services\OtpService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

/**
 * OTP page (Figma 06). The account comes only from the session (after a correct password),
 * never from the URL. Only a correct code logs the user in.
 */
class OtpController extends Controller
{
    public function __construct(private readonly PendingAccount $pending, private readonly OtpService $otps) {}

    public function show(): View|RedirectResponse
    {
        $user = $this->pendingLinkedUser();
        if (! $user instanceof User) {
            return $user;
        }

        $current = $this->otps->current($user, OtpPurpose::Login);

        return view('auth.verify-otp', [
            'secondsLeft' => $current ? max(0, (int) now()->diffInSeconds($current->expires_at)) : 0,
            'resendIn' => $this->otps->secondsUntilNextCode($user, OtpPurpose::Login),
        ]);
    }

    public function verify(VerifyOtpRequest $request): RedirectResponse
    {
        $user = $this->pendingLinkedUser();
        if (! $user instanceof User) {
            return $user;
        }

        $result = $this->otps->verify($user, $request->validated('code'), OtpPurpose::Login);

        if ($result !== OtpResult::Valid) {
            return back()->withErrors(['code' => $result->message($this->otps->triesLeftFor($user, OtpPurpose::Login))]);
        }

        $this->pending->forget();
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function resend(): RedirectResponse
    {
        $user = $this->pendingLinkedUser();
        if (! $user instanceof User) {
            return $user;
        }

        try {
            $this->otps->issue($user, OtpPurpose::Login);
        } catch (OtpThrottled|OtpNotSent $problem) {
            return redirect()->route('otp.show')->withErrors(['resend' => $problem->userMessage()]);
        }

        return redirect()->route('otp.show')->with('status', __('A new code has been sent to your Telegram.'));
    }

    /** The account that passed the password step, or where to send the visitor instead. */
    private function pendingLinkedUser(): User|RedirectResponse
    {
        $user = $this->pending->user();

        return match (true) {
            $user === null => redirect()->route('login')->with('status', __('Log in with your password first.')),
            $user->telegram_linked_at === null => redirect()->route('telegram.link'),
            default => $user,
        };
    }
}
