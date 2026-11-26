<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Requests\Instructor\AvailabilityPageRequest;
use App\Http\Requests\Instructor\AvailabilityRequest;
use App\Models\Availability;
use App\Services\Instructor\AvailabilityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;

/** Set availability (Figma 03): own month calendar with holidays, the add form and the chosen day's slots. */
class AvailabilityController extends InstructorPageController
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function index(AvailabilityPageRequest $request): View
    {
        $instructor = $this->instructor($request);
        $month = $request->month();
        $day = $request->day();

        return view('instructor.availability.index', [
            'month' => $month,
            'day' => $day,
            'slots' => $this->availability->monthSlots($instructor, $month),
            'holidays' => $this->availability->monthHolidays($month),
            'holidayOnDay' => $this->availability->holidayOn($day),
            'daySlots' => $this->availability->slotsOn($instructor, $day),
            'editing' => null,
        ]);
    }

    public function store(AvailabilityRequest $request): RedirectResponse
    {
        $slot = $this->availability->add($this->instructor($request), $request->validated());

        return $this->backToDay($slot->available_date, __('The time slot was saved.'));
    }

    private function backToDay(Carbon $day, string $message): RedirectResponse
    {
        return redirect()->route('instructor.availability.index', ['date' => $day->toDateString()])->with('status', $message);
    }
}
