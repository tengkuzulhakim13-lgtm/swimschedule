<?php

namespace App\Services\Member;

use App\Enums\BookingStatus;
use App\Enums\ClassSessionStatus;
use App\Enums\InstructorStatus;
use App\Models\ClassSession;
use App\Models\Package;
use App\Services\HolidayLookup;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The class sessions a member can choose for a package (H4, business rule 5): scheduled (not
 * cancelled or completed), starting later than now, at the package's difficulty (skill level),
 * with an assigned instructor who is active. Each comes with booked_count (bookings that are
 * not cancelled), so seats left = capacity - booked_count. Holidays come from public_holidays.
 */
class AvailableSessions
{
    public function __construct(private readonly HolidayLookup $holidays) {}

    /** @param  array{pool?: ?int, date?: ?string, time?: ?string}  $filters */
    public function list(Package $package, array $filters = []): Collection
    {
        return $this->query($package)
            ->when($filters['pool'] ?? null, fn (Builder $query, $pool) => $query->where('pool_id', $pool))
            ->when($filters['date'] ?? null, fn (Builder $query, $date) => $query->whereDate('session_date', $date))
            ->when($filters['time'] ?? null, fn (Builder $query, $time) => $query->where('start_time', $time.':00'))
            ->get();
    }

    public function find(Package $package, int $id): ?ClassSession
    {
        return $this->query($package)->whereKey($id)->first();
    }

    /** @param  list<int>  $ids  the ones still available, in date order */
    public function only(Package $package, array $ids): Collection
    {
        return $ids === [] ? new Collection : $this->query($package)->whereKey($ids)->get();
    }

    /** @return array<string, string> "16:00" => "4:00 PM", the start times of the package's available sessions */
    public function startTimes(Package $package): array
    {
        return $this->query($package)->reorder()->distinct()->orderBy('start_time')->pluck('start_time')
            ->mapWithKeys(fn (string $time) => [substr($time, 0, 5) => Carbon::parse($time)->format('g:i A')])
            ->all();
    }

    /** @return array<string, string> Y-m-d => holiday name, for the dates of these sessions */
    public function holidays(Collection $sessions): array
    {
        return $sessions->isEmpty() ? [] : $this->holidays->between($sessions->min('session_date'), $sessions->max('session_date'));
    }

    private function query(Package $package): Builder
    {
        return ClassSession::where('status', ClassSessionStatus::Scheduled)
            ->where('skill_level_id', $package->skill_level_id)
            ->whereHas('instructor', fn (Builder $query) => $query->where('status', InstructorStatus::Active))
            ->where(fn (Builder $query) => $query->whereDate('session_date', '>', today())
                ->orWhere(fn (Builder $query) => $query->whereDate('session_date', today())->where('start_time', '>', now()->format('H:i:s'))))
            ->with(['instructor', 'pool'])
            ->withCount(['bookings as booked_count' => fn (Builder $query) => $query->where('status', '!=', BookingStatus::Cancelled)])
            ->orderBy('session_date')->orderBy('start_time')->orderBy('id');
    }
}
