<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Requests\Instructor\RosterRequest;
use App\Services\Instructor\RosterService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** Class roster and attendance (Figma I4) for one of the instructor's own sessions; another instructor's session is 403. */
class RosterController extends InstructorPageController
{
    public function __invoke(RosterRequest $request, RosterService $roster): View
    {
        $instructor = $this->instructor($request);
        $session = $request->chosenSession() ?? $roster->defaultSession($instructor);

        if ($session !== null) {
            Gate::authorize('viewRoster', $session);
            $session->load(['skillLevel', 'pool']);
        }

        return view('instructor.roster.index', [
            'session' => $session,
            'choices' => $roster->choices($instructor, $session),
            'rows' => $session ? $roster->rows($session) : [],
        ]);
    }
}
