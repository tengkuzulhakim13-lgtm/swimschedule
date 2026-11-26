<?php

namespace App\Services\Admin;

use App\Enums\BookingStatus;
use App\Models\ClassSession;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/** The class sessions table (F9): sessions from today on (also cancelled ones), by date and time. */
class SessionList
{
    public const PER_PAGE = 20;

    public function upcoming(): LengthAwarePaginator
    {
        return ClassSession::query()
            ->whereDate('session_date', '>=', today())
            ->with(['instructor', 'pool', 'skillLevel'])
            ->withCount(['bookings' => fn ($query) => $query->where('status', '!=', BookingStatus::Cancelled)])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->paginate(self::PER_PAGE);
    }
}
