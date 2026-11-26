<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\ChoosePackageRequest;
use App\Http\Requests\Member\PackagePageRequest;
use App\Models\Package;
use App\Models\Swimmer;
use App\Services\Member\BookingWizard;
use App\Services\Member\SwimmerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Route;

/** Booking step 1 (Figma 04): pick the swimmer and one package; the choice is kept in the session. */
class BookPackageController extends MemberPageController
{
    public function __construct(private readonly BookingWizard $wizard) {}

    public function show(PackagePageRequest $request, SwimmerService $swimmers): View
    {
        $member = $this->member($request);
        $swimmer = $request->preselected() ?? $this->wizard->swimmer($member);

        return view('member.book.package', [
            'member' => $member,
            'swimmers' => $swimmers->forMember($member),
            'swimmerId' => $swimmer?->id,
            'packageId' => $this->wizard->package()?->id,
            'packages' => Package::with('skillLevel')->orderBy('fee')->orderBy('name')->get(),
        ]);
    }

    public function store(ChoosePackageRequest $request): RedirectResponse
    {
        $this->wizard->choose(Swimmer::findOrFail($request->validated('swimmer_id')), Package::findOrFail($request->validated('package_id')));

        return Route::has('member.book.sessions')
            ? redirect()->route('member.book.sessions')
            : redirect()->route('member.book.package')->with('status', __('Package chosen. Choosing sessions comes next.'));
    }
}
