<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\SwimmerRequest;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Services\Member\SwimmerService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** My swimmers (Figma S2): own swimmer cards, add a swimmer, edit an own swimmer (no delete: not in the plan). */
class SwimmerController extends MemberPageController
{
    public function __construct(private readonly SwimmerService $swimmers) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Swimmer::class);

        return $this->page($request, null);
    }

    public function store(SwimmerRequest $request): RedirectResponse
    {
        $swimmer = $this->swimmers->create($this->member($request), $request->validated());

        return redirect()->route('member.swimmers.index')->with('status', __(':name was added.', ['name' => $swimmer->full_name]));
    }

    public function edit(Request $request, Swimmer $swimmer): View
    {
        Gate::authorize('update', $swimmer);

        return $this->page($request, $swimmer);
    }

    public function update(SwimmerRequest $request, Swimmer $swimmer): RedirectResponse
    {
        $this->swimmers->update($swimmer, $request->validated());

        return redirect()->route('member.swimmers.index')->with('status', __(':name was saved.', ['name' => $swimmer->full_name]));
    }

    private function page(Request $request, ?Swimmer $editing): View
    {
        $member = $this->member($request);

        return view('member.swimmers.index', [
            'member' => $member,
            'swimmers' => $this->swimmers->forMember($member),
            'editing' => $editing,
            'levels' => SkillLevel::orderBy('id')->pluck('name', 'id')->all(),
        ]);
    }
}
