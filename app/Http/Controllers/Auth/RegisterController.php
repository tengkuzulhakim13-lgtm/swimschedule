<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\Auth\PendingAccount;
use App\Services\Auth\RegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Sign-up page. New accounts are pending and go on to link Telegram (D3). */
class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register', ['roles' => RegisterRequest::ROLES]);
    }

    public function store(RegisterRequest $request, RegistrationService $registration, PendingAccount $pending): RedirectResponse
    {
        $user = $registration->register($request->safe()->only(['first_name', 'last_name', 'email', 'phone', 'role', 'password']));

        $pending->remember($user);

        return redirect()->route('telegram.link')->with('status', __('Your account was created. Link Telegram next: your login codes are sent there.'));
    }
}
