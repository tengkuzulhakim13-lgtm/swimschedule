<?php

namespace App\Services\Admin;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

/**
 * The user management list (F2): instructor and member accounts only, never the admin.
 * Search matches the username, the email or the profile's full name.
 */
class UserDirectory
{
    public const PER_PAGE = 20;

    /** @param  array{search?: ?string, role?: ?string}  $filters */
    public function search(array $filters): LengthAwarePaginator
    {
        return $this->managed()
            ->with(['instructor', 'member'])
            ->when(filled($filters['role'] ?? null), fn (Builder $query) => $query->where('role', Role::from($filters['role'])))
            ->when(filled($filters['search'] ?? null), fn (Builder $query) => $this->matching($query, $filters['search']))
            ->orderByRaw('case when status = ? then 0 else 1 end', [UserStatus::Pending->value])
            ->orderBy('id')
            ->paginate(self::PER_PAGE)
            ->withQueryString();
    }

    public function pendingCount(): int
    {
        return $this->managed()->where('status', UserStatus::Pending)->count();
    }

    /** Instructor and member accounts: the only ones the admin manages. */
    private function managed(): Builder
    {
        return User::query()->whereIn('role', [Role::Instructor, Role::Member]);
    }

    private function matching(Builder $query, string $search): void
    {
        $like = '%'.trim($search).'%';

        $query->where(fn (Builder $query) => $query
            ->where('username', 'like', $like)
            ->orWhere('email', 'like', $like)
            ->orWhereHas('instructor', fn (Builder $query) => $query->where('full_name', 'like', $like))
            ->orWhereHas('member', fn (Builder $query) => $query->where('full_name', 'like', $like)));
    }
}
