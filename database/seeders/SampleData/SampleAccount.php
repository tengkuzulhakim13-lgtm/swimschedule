<?php

namespace Database\Seeders\SampleData;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use RuntimeException;

/**
 * Creates and finds sample accounts. Every sample account uses the development-only
 * password from config('swimschedule.sample_password'); Telegram is left unlinked.
 */
final class SampleAccount
{
    public static function create(string $username, string $phone, Role $role, UserStatus $status = UserStatus::Active): User
    {
        $password = config('swimschedule.sample_password');

        if (blank($password)) {
            throw new RuntimeException('Set SAMPLE_PASSWORD in .env before seeding sample data.');
        }

        $user = new User([
            'username' => $username,
            'email' => "{$username}@swimschedule.test",
            'password' => $password,
            'phone' => $phone,
        ]);
        $user->role = $role;
        $user->status = $status;
        $user->save();

        return $user;
    }

    public static function find(string $username): User
    {
        return User::where('username', $username)->sole();
    }
}
