<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Services\Auth\LoginService;
use App\Services\Auth\PendingAccount;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Login page and the password step. Nobody is logged in here; the one-time code (D5) does that. */
class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, LoginService $login, PendingAccount $pending): RedirectResponse
    {
        $user = $login->check($request->validated('login'), $request->validated('password'));

        if ($user === null) {
            return back()
                ->withErrors(['login' => __('These login details do not match our records.')])
                ->onlyInput('login');
        }

        if ($user->telegram_linked_at === null) {
            $pending->remember($user);

            return redirect()->route('telegram.link')->with('status', __('Link Telegram before you log in. Your login codes are sent there.'));
        }

        return redirect()->route('login')->with('status', __('Password accepted. The one-time code step comes next (D5).'));
    }
}
