<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\Auth\PendingAccount;
use App\Services\Messaging\MessageSender;
use App\Services\TelegramLinkService;
use App\Services\TelegramService;
use Illuminate\Http\RedirectResponse;

/**
 * Local development only (route has local.only, so 404 elsewhere): marks the pending account
 * as linked without the bot. Also 404 while the real Telegram sender is in use.
 */
class SimulateTelegramLinkController extends Controller
{
    public function __invoke(PendingAccount $pending, TelegramLinkService $links, MessageSender $sender): RedirectResponse
    {
        abort_if($sender instanceof TelegramService, 404);
        $user = $pending->user() ?? abort(404);

        if ($user->telegram_linked_at === null) {
            $links->simulate($user);
        }

        return redirect()->route('telegram.link')->with('status', __('Telegram linked (simulated). The confirmation is in the dev inbox.'));
    }
}
