<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Notifications and announcements page (Figma 09); only the signed-in user's own rows. */
class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('notifications.index', [
            'notifications' => $this->notifications->notificationsFor($user),
            'unreadCount' => $this->notifications->unreadCount($user),
            'announcements' => $this->notifications->announcementsFor($user),
        ]);
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        return redirect()->route('notifications.index')->with('status', __('All notifications are marked as read.'));
    }
}
