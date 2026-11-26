<?php

namespace App\Services\Admin;

use App\Enums\CertificationStatus;
use App\Enums\ClassSessionStatus;
use App\Models\Instructor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

/**
 * The admin Instructors page (F5): every instructor with a certification summary and the
 * weekly workload (classes this week, Monday to Sunday, not cancelled), and the selected
 * instructor's own certifications.
 */
class InstructorOverview
{
    public function list(): Collection
    {
        $start = today()->startOfWeek(Carbon::MONDAY);
        $end = today()->endOfWeek(Carbon::SUNDAY);

        return Instructor::query()
            ->with(['user', 'certifications'])
            ->withCount(['classSessions as classes_this_week' => fn ($query) => $query
                ->where('status', '!=', ClassSessionStatus::Cancelled)
                ->whereDate('session_date', '>=', $start)
                ->whereDate('session_date', '<=', $end)])
            ->orderBy('full_name')
            ->get();
    }

    /**
     * The most urgent certification state for the list: "1 expired", "1 expiring soon",
     * otherwise "3 valid" (or null when there are none).
     *
     * @return array{status: CertificationStatus, count: int}|null
     */
    public function certificationSummary(Instructor $instructor): ?array
    {
        $counts = $instructor->certifications->countBy(fn ($certification) => $certification->status()->value);

        foreach ([CertificationStatus::Expired, CertificationStatus::ExpiringSoon, CertificationStatus::Valid] as $status) {
            if (($counts[$status->value] ?? 0) > 0) {
                return ['status' => $status, 'count' => $counts[$status->value]];
            }
        }

        return null;
    }

    /** The instructor shown in the detail panel: the one asked for, otherwise the first in the list. */
    public function selected(Collection $instructors, ?int $id): ?Instructor
    {
        $selected = $id === null ? $instructors->first() : $instructors->firstWhere('id', $id);
        $selected?->setRelation('certifications', $selected->certifications->sortBy('expiry_date')->values());

        return $selected;
    }
}
