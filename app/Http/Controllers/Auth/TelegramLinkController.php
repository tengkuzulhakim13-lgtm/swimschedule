<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PendingAccount;
use App\Services\Messaging\MessageSender;
use App\Services\TelegramLinkService;
use App\Services\TelegramService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Link Telegram page for the account that just signed up or passed the password step. */
class TelegramLinkController extends Controller
{
    public function show(PendingAccount $pending, TelegramLinkService $links): View|RedirectResponse
    {
        $user = $pending->user();

        if ($user === null) {
            return redirect()->route('login')->with('status', __('Log in first to link Telegram.'));
        }

        return view('auth.link-telegram', [
            'user' => $user,
            'linkUrl' => $user->telegram_linked_at ? null : $links->createLink($user),
            // Local only, and not while the real bot is sending (a pretend chat could not receive codes).
            'canSimulate' => app()->isLocal() && ! app(MessageSender::class) instanceof TelegramService,
        ]);
    }
}
