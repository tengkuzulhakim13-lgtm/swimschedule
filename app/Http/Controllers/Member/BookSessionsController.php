<?php

namespace App\Http\Controllers\Member;

use App\Exceptions\SessionSelectionRefused;
use App\Http\Requests\Member\SelectSessionRequest;
use App\Http\Requests\Member\SessionsPageRequest;
use App\Models\Member;
use App\Services\Member\BookingWizard;
use App\Services\Member\BookSessionsPage;
use App\Services\Member\SessionSelection;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Booking step 2 (Figma S3): choose up to the package's number of classes. The swimmer and
 * package come from the session (re-checked as the member's own on every request); the chosen
 * classes are kept in the session only (H5 saves the bookings).
 */
class BookSessionsController extends MemberPageController
{
    public function __construct(private readonly BookingWizard $wizard, private readonly SessionSelection $selection) {}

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
        [$swimmer, $package] = $this->choices($this->member($request)) ?? [null, null];

        if ($swimmer === null) {
            return $this->startAgain();
        }

        try {
            $session = $this->selection->select($swimmer, $package, (int) $request->validated('session_id'));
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

    /** The member's own swimmer and the package from step 1, or null when step 1 is not done. */
    private function choices(Member $member): ?array
    {
        $swimmer = $this->wizard->swimmer($member);
        $package = $this->wizard->package();

        if ($swimmer === null || $package === null) {
            return null;
        }

        Gate::authorize('book', $swimmer);

        return [$swimmer, $package];
    }

    private function startAgain(): RedirectResponse
    {
        return redirect()->route('member.book.package')->with('error', __('Choose a swimmer and a package first.'));
    }
}
