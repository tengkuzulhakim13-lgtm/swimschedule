<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Services\Admin\SessionCancellationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** POST /admin/sessions/{session}/cancel: the session stays in the list as cancelled; booked members are told. */
class SessionCancellationController extends Controller
{
    public function __invoke(ClassSession $session, SessionCancellationService $cancellations): RedirectResponse
    {
        Gate::authorize('cancel', $session);
        $cancellations->cancel($session);

        return redirect()->route('admin.sessions.index')->with('status', __('The session was cancelled. Booked members have been told.'));
    }
}
