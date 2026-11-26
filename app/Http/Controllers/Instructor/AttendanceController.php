<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Requests\Instructor\SaveAttendanceRequest;
use App\Models\ClassSession;
use App\Services\Instructor\AttendanceService;
use Illuminate\Http\RedirectResponse;

/** POST /instructor/roster/{session}/attendance: one Save attendance for the whole roster. */
class AttendanceController extends InstructorPageController
{
    public function __invoke(SaveAttendanceRequest $request, ClassSession $session, AttendanceService $attendance): RedirectResponse
    {
        $saved = $attendance->save($session, $request->validated());

        return redirect()->route('instructor.roster', ['session' => $session->id])
            ->with('status', trans_choice('Attendance saved for :count swimmer.|Attendance saved for :count swimmers.', $saved));
    }
}
