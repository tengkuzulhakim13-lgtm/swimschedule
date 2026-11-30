<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\SessionSelectionRefused;
use App\Http\Requests\Member\SelectSessionRequest;
use App\Http\Requests\Member\SessionsPageRequest;
use App\Services\Member\BookingWizard;
use App\Services\Member\BookSessionsPage;
use App\Services\Member\SessionSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Booking step 2 (Figma S3): choose up to the package's number of classes. The swimmer and
 * package come from the session (re-checked as the member's own on every request); the chosen
 * classes are kept in the session only (step 3 saves the bookings).
 */
class BookSessionsController extends BookingStepController
{
    public function __construct(BookingWizard $wizard, private readonly SessionSelection $selection)
    {
        parent::__construct($wizard);
    }

    public function show(SessionsPageRequest $request, BookSessionsPage $page): View|RedirectResponse
    {
        $member = $this->member($request);
        [$swimmer, $package] = $this->choices($member) ?? [null, null];

        if ($swimmer === null) {
            return $this->startAgain();
        }

        return view('member.book.sessions', $page->data($member, $swimmer, $package, $request->filters()));
    }

    public function select(SelectSessionRequest $request): RedirectResponse
    {
        $member = $this->member($request);
        [$swimmer, $package] = $this->choices($member) ?? [null, null];

        if ($swimmer === null) {
            return $this->startAgain();
        }

        try {
            $more = $this->wizard->enrolment($member) !== null;
            $session = $this->selection->select($swimmer, $package, (int) $request->validated('session_id'), $this->wizard->limit($member, $package), $more);
        } catch (SessionSelectionRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return back()->with('status', __(':when chosen.', ['when' => SessionSelection::label($session)]));
    }

    public function remove(SelectSessionRequest $request): RedirectResponse
    {
        if ($this->choices($this->member($request)) === null) {
            return $this->startAgain();
        }

        $this->selection->remove((int) $request->validated('session_id'));

        return back()->with('status', __('The class was removed from your choice.'));
    }
}
