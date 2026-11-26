<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Models\SkillLevel;
use App\Services\Admin\ReportService;
use Illuminate\Contracts\View\View;

/** Reports (Figma A7), read-only: month and skill level chips, four numbers, chart, workload, attendance summary. */
class ReportController extends Controller
{
    public function __invoke(ReportRequest $request): View
    {
        $month = $request->month();
        $level = $request->level();

        return view('admin.reports.index', [
            ...(new ReportService($month, $level))->build(),
            'month' => $month,
            'level' => $level,
            'months' => [$month->copy()->subMonth(), $month, $month->copy()->addMonth()],
            'levels' => SkillLevel::orderBy('id')->pluck('name', 'id')->all(),
        ]);
    }
}
