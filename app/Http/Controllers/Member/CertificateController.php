<?php

namespace App\Http\Controllers\Member;

use App\Http\Requests\Member\MemberPageRequest;
use App\Models\Swimmer;
use App\Models\SwimmerCertificate;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Certificates (H12): the list of the member's own swimmers' certificates, and one printable
 * certificate (the stored copies of the swimmer name, level and package, the issue date and the
 * number). Another member's certificate is 403.
 */
class CertificateController extends MemberPageController
{
    public function index(MemberPageRequest $request): View
    {
        $member = $this->member($request);

        return view('member.certificates.index', [
            'certificates' => SwimmerCertificate::whereIn('swimmer_id', Swimmer::where('member_id', $member->id)->select('id'))
                ->latest('issued_on')->latest('id')->get(),
        ]);
    }

    public function show(MemberPageRequest $request, SwimmerCertificate $certificate): View
    {
        Gate::authorize('view', $certificate);

        return view('member.certificates.show', ['certificate' => $certificate]);
    }
}
