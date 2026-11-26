<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookingIndexRequest;
use App\Services\Admin\BookingOverview;
use Illuminate\Contracts\View\View;

/** Bookings (Figma A5): one page, three tabs; only the chosen tab's table is loaded and shown. */
class BookingController extends Controller
{
    public function index(BookingIndexRequest $request, BookingOverview $overview): View
    {
        $tab = $request->tab();

        return view('admin.bookings.index', [
            'tab' => $tab,
            'counts' => $overview->counts(),
            'rows' => match ($tab) {
                'reschedule' => $overview->rescheduleRequests(),
                'waitlist' => $overview->waitlist(),
                default => $overview->bookings(),
            },
        ]);
    }
}
