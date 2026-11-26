<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Services\TelegramLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * POST /profile/telegram: a fresh one-time Telegram link for the signed-in user, shown once
 * on the profile page. Does nothing when Telegram is already linked.
 */
class ProfileTelegramController extends Controller
{
    public function __invoke(Request $request, TelegramLinkService $links): RedirectResponse
    {
        $user = $request->user();
        $redirect = redirect()->route('profile.show');

        if ($user->telegram_linked_at !== null) {
            return $redirect;
        }

        $url = $links->createLink($user);

        return $url === null
            ? $redirect->with('telegram_error', __('Telegram linking is not available yet. Please try again later.'))
            : $redirect->with('telegram_link', $url);
    }
}
