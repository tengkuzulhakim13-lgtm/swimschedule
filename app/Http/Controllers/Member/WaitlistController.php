<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\WaitlistRefused;
use App\Http\Requests\Member\JoinWaitlistRequest;
use App\Models\WaitlistEntry;
use App\Services\Member\BookingWizard;
use App\Services\WaitlistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** K2: join a full class's waitlist from booking step 2, and leave it (own swimmers only). */
class WaitlistController extends BookingStepController
{
    public function __construct(BookingWizard $wizard, private readonly WaitlistService $waitlist)
    {
        parent::__construct($wizard);
    }

    public function store(JoinWaitlistRequest $request): RedirectResponse
    {
        [$swimmer, $package] = $this->choices($this->member($request)) ?? [null, null];

        if ($swimmer === null) {
            return $this->startAgain();
        }

        try {
            $entry = $this->waitlist->join($swimmer, $package, (int) $request->validated('session_id'));
        } catch (WaitlistRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return back()->with('status', __(':name is on the waitlist (number :rank). If a seat opens, the class is booked automatically.', ['name' => $swimmer->full_name, 'rank' => $this->waitlist->rank($entry)]));
    }

    public function destroy(WaitlistEntry $waitlistEntry): RedirectResponse
    {
        Gate::authorize('delete', $waitlistEntry);
        $this->waitlist->leave($waitlistEntry);

        return back()->with('status', __(':name left the waitlist.', ['name' => $waitlistEntry->swimmer->full_name]));
    }
}
