<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\SessionConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClassSessionRequest;
use App\Models\ClassSession;
use App\Services\Admin\ClassSessionService;
use App\Services\Admin\SessionList;
use App\Services\HolidayLookup;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Class sessions (Figma A4): the sessions table with the create form, and the edit page. */
class ClassSessionController extends Controller
{
    public function __construct(private readonly ClassSessionService $sessions) {}

    public function index(SessionList $list, HolidayLookup $holidays): View
    {
        Gate::authorize('viewAny', ClassSession::class);
        $page = $list->upcoming();

        return view('admin.sessions.index', [
            'sessions' => $page,
            'holidays' => $page->isEmpty() ? [] : $holidays->between($page->first()->session_date, $page->last()->session_date),
            'options' => $this->sessions->formOptions(),
        ]);
    }

    public function store(ClassSessionRequest $request): RedirectResponse
    {
        try {
            $session = $this->sessions->create($request->validated(), $request->user()->admin);
        } catch (SessionConflict $conflict) {
            return back()->withInput()->with('conflict', $conflict->getMessage());
        }

        return $this->saved($session, __('The session was created.'));
    }

    public function edit(ClassSession $session): View
    {
        Gate::authorize('update', $session);

        return view('admin.sessions.edit', ['session' => $session, 'options' => $this->sessions->formOptions()]);
    }

    public function update(ClassSessionRequest $request, ClassSession $session): RedirectResponse
    {
        try {
            $this->sessions->update($session, $request->validated());
        } catch (SessionConflict $conflict) {
            return back()->withInput()->with('conflict', $conflict->getMessage());
        }

        return $this->saved($session->refresh(), __('The session was saved.'));
    }

    private function saved(ClassSession $session, string $message): RedirectResponse
    {
        return redirect()->route('admin.sessions.index')
            ->with('status', $message)
            ->with('holiday_warning', $this->sessions->holidayWarning($session));
    }
}
