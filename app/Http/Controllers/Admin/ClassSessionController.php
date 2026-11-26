<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSession;
use App\Services\Admin\SessionList;
use App\Services\HolidayLookup;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Class sessions (Figma A4): the sessions table. */
class ClassSessionController extends Controller
{
    public function index(SessionList $list, HolidayLookup $holidays): View
    {
        Gate::authorize('viewAny', ClassSession::class);
        $sessions = $list->upcoming();

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'holidays' => $sessions->isEmpty() ? [] : $holidays->between($sessions->first()->session_date, $sessions->last()->session_date),
        ]);
    }
}
