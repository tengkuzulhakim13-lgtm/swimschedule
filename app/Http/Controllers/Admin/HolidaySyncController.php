<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SyncHolidaysRequest;
use App\Services\HolidaySyncService;
use Illuminate\Http\RedirectResponse;

/** POST /admin/holidays/sync (J7): syncs this year and next year from the holidays API and shows the result. */
class HolidaySyncController extends Controller
{
    public function __invoke(SyncHolidaysRequest $request, HolidaySyncService $sync): RedirectResponse
    {
        $result = $sync->sync([now()->year, now()->year + 1]);
        $back = redirect()->route('admin.holidays.index');

        return $result->ok
            ? $back->with('status', __('Synced :years from the :source: :counts.', ['years' => $result->yearsLabel(), 'source' => $result->source, 'counts' => $result->counts()]))
            : $back->with('error', __('Sync failed: :reason. The existing holidays were kept.', ['reason' => $result->error]));
    }
}
