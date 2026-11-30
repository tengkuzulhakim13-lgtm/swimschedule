<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\ProgressRequest;
use App\Services\Member\SwimmerProgress;
use App\Services\Member\SwimmerService;
use Illuminate\Contracts\View\View;

/** Progress and attendance (H8, Figma S6): one of the member's own swimmers at a time, chosen by a chip. */
class ProgressController extends MemberPageController
{
    public function __invoke(ProgressRequest $request, SwimmerService $swimmers, SwimmerProgress $progress): View
    {
        $member = $this->member($request);
        $own = $swimmers->forMember($member);
        $swimmer = $request->chosen() ?? $own->first();

        return view('member.progress.index', [
            'swimmers' => $own,
            'swimmer' => $swimmer?->loadMissing('skillLevel'),
            'progress' => $swimmer ? $progress->for($swimmer) : null,
        ]);
    }
}
