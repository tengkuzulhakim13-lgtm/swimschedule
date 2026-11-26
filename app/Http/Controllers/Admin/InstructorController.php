<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InstructorIndexRequest;
use App\Services\Admin\InstructorOverview;
use Illuminate\Contracts\View\View;

/** Instructor management (Figma A2): list with certifications and workload, and a detail panel. */
class InstructorController extends Controller
{
    public function index(InstructorIndexRequest $request, InstructorOverview $overview): View
    {
        $instructors = $overview->list();
        $selectedId = $request->validated('instructor');

        return view('admin.instructors.index', [
            'instructors' => $instructors,
            'summaries' => $instructors->mapWithKeys(fn ($instructor) => [$instructor->id => $overview->certificationSummary($instructor)]),
            'selected' => $overview->selected($instructors, $selectedId === null ? null : (int) $selectedId),
        ]);
    }
}
