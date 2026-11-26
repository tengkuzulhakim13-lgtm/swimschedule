<?php

namespace App\Http\Controllers\Instructor;

use App\Http\Requests\Instructor\AvailabilityPageRequest;
use App\Http\Requests\Instructor\AvailabilityRequest;
use App\Models\Availability;
use App\Models\Instructor;
use App\Services\Instructor\AvailabilityService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/** Set availability (Figma 03): own month calendar with holidays, the add or edit form and the chosen day's slots. */
class AvailabilityController extends InstructorPageController
{
    public function __construct(private readonly AvailabilityService $availability) {}

    public function index(AvailabilityPageRequest $request): View
    {
        return $this->page($this->instructor($request), $request->month(), $request->day());
    }

    public function store(AvailabilityRequest $request): RedirectResponse
    {
        $slot = $this->availability->add($this->instructor($request), $request->validated());

        return $this->backToDay($slot->available_date, __('The time slot was saved.'));
    }

    public function edit(Request $request, Availability $availability): View
    {
        Gate::authorize('update', $availability);
        $day = $availability->available_date;

        return $this->page($this->instructor($request), $day->copy()->startOfMonth(), $day, $availability);
    }

    public function update(AvailabilityRequest $request, Availability $availability): RedirectResponse
    {
        $this->availability->update($availability, $request->validated());

        return $this->backToDay($availability->refresh()->available_date, __('The time slot was saved.'));
    }

    public function destroy(Availability $availability): RedirectResponse
    {
        Gate::authorize('delete', $availability);
        $day = $availability->available_date;
        $this->availability->delete($availability);

        return $this->backToDay($day, __('The time slot was deleted.'));
    }

    private function page(Instructor $instructor, Carbon $month, Carbon $day, ?Availability $editing = null): View
    {
        return view('instructor.availability.index', [
            'month' => $month,
            'day' => $day,
            'slots' => $this->availability->monthSlots($instructor, $month),
            'holidays' => $this->availability->monthHolidays($month),
            'holidayOnDay' => $this->availability->holidayOn($day),
            'daySlots' => $this->availability->slotsOn($instructor, $day),
            'editing' => $editing,
        ]);
    }

    private function backToDay(Carbon $day, string $message): RedirectResponse
    {
        return redirect()->route('instructor.availability.index', ['date' => $day->toDateString()])->with('status', $message);
    }
}
