<?php

namespace App\Http\Controllers\Profile;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profile\UnlinkTelegramRequest;
use App\Services\Profile\TelegramUnlinkService;
use Illuminate\Http\RedirectResponse;

/**
 * POST /profile/telegram/unlink: unlinks Telegram from the signed-in account (current password
 * required). No account id in the route, so it never touches anyone else. The user stays logged in.
 */
class ProfileTelegramUnlinkController extends Controller
{
    public function __invoke(UnlinkTelegramRequest $request, TelegramUnlinkService $unlinks): RedirectResponse
    {
        $unlinks->unlink($request->user());

        return redirect()->route('profile.show')->with('status', __('Telegram was unlinked.'));
    }
}
