<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Services\Messaging\DevInbox;
use Illuminate\Contracts\View\View;

/** Local development only (route has local.only): the messages that would have gone to Telegram. */
class DevMessagesController extends Controller
{
    public function __invoke(DevInbox $inbox): View
    {
        return view('dev.messages', [
            'messages' => $inbox->messages(),
            'minutes' => config('swimschedule.dev_inbox_minutes'),
        ]);
    }
}
