<?php

namespace App\Services\Profile;

use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves the signed-in user's own profile (E1). Never touches role, status or username:
 * only the account's email and phone and the role profile's name and role fields.
 */
class ProfileService
{
    /** Role-profile fields a user may edit (only those their Form Request validated are present). */
    private const PROFILE_FIELDS = ['bio', 'emergency_contact'];

    /**
     * @param  array{first_name: string, last_name?: ?string, email: string, phone?: ?string, bio?: ?string, emergency_contact?: ?string}  $data
     */
    public function updateDetails(User $user, array $data): void
    {
        DB::transaction(function () use ($user, $data) {
            $user->fill(['email' => $data['email'], 'phone' => $data['phone'] ?? null])->save();

            $user->roleProfile()?->fill([
                'full_name' => PersonName::join($data['first_name'], $data['last_name'] ?? null),
                ...Arr::only($data, self::PROFILE_FIELDS),
            ])->save();
        });
    }

    /** New password (hashed by the model cast); a new remember token signs out "remember me" elsewhere. */
    public function changePassword(User $user, string $password): void
    {
        $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
    }
}
