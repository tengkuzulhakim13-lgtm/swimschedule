<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HolidayIndexRequest;
use App\Services\HolidayLookup;
use Illuminate\Contracts\View\View;

/** Public holidays (Admin11): the stored holidays of one year. Reads the table only; Sync comes in J7. */
class HolidayController extends Controller
{
    public function index(HolidayIndexRequest $request, HolidayLookup $holidays): View
    {
        $year = $request->year();

        return view('admin.holidays.index', [
            'year' => $year,
            'years' => $holidays->years(),
            'holidays' => $holidays->forYear($year),
        ]);
    }
}
