<?php

namespace App\Http\Controllers\Member;

use App\Models\Member;
use App\Services\Member\BookingWizard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Base for booking steps 2 and 3: the swimmer and package chosen in step 1 come from the
 * session, the swimmer re-checked as the member's own (SwimmerPolicy::book) on every request.
 */
abstract class BookingStepController extends MemberPageController
{
    public function __construct(protected readonly BookingWizard $wizard) {}

    /** The member's own swimmer and the package from step 1, or null when step 1 is not done. */
    protected function choices(Member $member): ?array
    {
        $swimmer = $this->wizard->swimmer($member);
        $package = $this->wizard->package();

        if ($swimmer === null || $package === null) {
            return null;
        }

        Gate::authorize('book', $swimmer);

        return [$swimmer, $package];
    }

    protected function startAgain(): RedirectResponse
    {
        return redirect()->route('member.book.package')->with('error', __('Choose a swimmer and a package first.'));
    }
}
