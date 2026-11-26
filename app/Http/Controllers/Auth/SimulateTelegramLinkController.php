<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PendingAccount;
use App\Services\TelegramLinkService;
use Illuminate\Http\RedirectResponse;

/** Local development only (route has local.only): marks the pending account as linked without the bot. */
class SimulateTelegramLinkController extends Controller
{
    public function __invoke(PendingAccount $pending, TelegramLinkService $links): RedirectResponse
    {
        $user = $pending->user() ?? abort(404);

        if ($user->telegram_linked_at === null) {
            $links->simulate($user);
        }

        return redirect()->route('telegram.link')->with('status', __('Telegram linked (simulated). The confirmation is in the dev inbox.'));
    }
}
