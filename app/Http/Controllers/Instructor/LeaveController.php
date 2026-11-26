<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Requests\Instructor\LeaveRequestRequest;
use App\Models\LeaveRequest;
use App\Services\Instructor\LeaveService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Request leave (Figma I5): the form and the instructor's own leave history with Cancel for pending requests. */
class LeaveController extends InstructorPageController
{
    public function __construct(private readonly LeaveService $leave) {}

    public function index(Request $request): View
    {
        return view('instructor.leave.index', ['history' => $this->leave->history($this->instructor($request))]);
    }

    public function store(LeaveRequestRequest $request): RedirectResponse
    {
        $this->leave->submit($this->instructor($request), $request->validated());

        return redirect()->route('instructor.leave.index')->with('status', __('Your leave request was sent and is pending.'));
    }

    public function cancel(LeaveRequest $leaveRequest): RedirectResponse
    {
        Gate::authorize('cancel', $leaveRequest);
        $this->leave->cancel($leaveRequest);

        return redirect()->route('instructor.leave.index')->with('status', __('The leave request was cancelled.'));
    }
}
