<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Requests\Instructor\ScheduleRequest;
use App\Services\Instructor\ScheduleService;
use Illuminate\Contracts\View\View;

/** My schedule (Figma I3): own sessions as a week grid, a month calendar or a list, with public holidays marked. */
class ScheduleController extends InstructorPageController
{
    public function __invoke(ScheduleRequest $request, ScheduleService $schedule): View
    {
        $view = $request->view();
        $day = $request->day();
        [$from, $to] = $schedule->period($view, $day);
        $sessions = $schedule->sessions($this->instructor($request), $from, $to);
        $week = $view === 'week';

        return view('instructor.schedule.index', [
            'view' => $view,
            'day' => $day,
            'from' => $from,
            'sessions' => $sessions,
            'holidays' => $schedule->holidays($from, $to),
            'events' => $week ? $schedule->weekEvents($sessions) : [],
            'times' => $week ? $schedule->weekTimes($sessions) : [],
            'labels' => $view === 'month' ? $schedule->monthLabels($sessions) : [],
            'prev' => route('instructor.schedule', ['view' => $view, 'date' => ($week ? $day->copy()->subWeek() : $day->copy()->subMonthNoOverflow())->toDateString()]),
            'next' => route('instructor.schedule', ['view' => $view, 'date' => ($week ? $day->copy()->addWeek() : $day->copy()->addMonthNoOverflow())->toDateString()]),
        ]);
    }
}
