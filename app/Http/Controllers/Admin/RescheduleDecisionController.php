<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\BookingMoveRefused;
use App\Http\Controllers\Controller;
use App\Models\RescheduleRequest;
use App\Services\Admin\RescheduleDecisionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Approve or reject a reschedule request (F12); a refused approval changes nothing and says why. */
class RescheduleDecisionController extends Controller
{
    public function __construct(private readonly RescheduleDecisionService $decisions) {}

    public function approve(RescheduleRequest $rescheduleRequest): RedirectResponse
    {
        Gate::authorize('decide', $rescheduleRequest);

        try {
            $this->decisions->approve($rescheduleRequest);
        } catch (BookingMoveRefused $refused) {
            return back()->with('error', $refused->getMessage());
        }

        return back()->with('status', __('The request was approved and the booking moved. The member has been told.'));
    }

    public function reject(RescheduleRequest $rescheduleRequest): RedirectResponse
    {
        Gate::authorize('decide', $rescheduleRequest);
        $this->decisions->reject($rescheduleRequest);

        return back()->with('status', __('The request was rejected. The member has been told.'));
    }
}
