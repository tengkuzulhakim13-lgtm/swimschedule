<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Creates the single admin account and its admins profile from config/swimschedule.php
 * (ADMIN_USERNAME, ADMIN_EMAIL, ADMIN_PASSWORD in .env). This is the only place an admin
 * is ever created. Running it again does nothing once an admin exists.
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = config('swimschedule.admin.username');
        $email = config('swimschedule.admin.email');
        $password = config('swimschedule.admin.password');

        if (blank($username) || blank($email) || blank($password)) {
            throw new RuntimeException('Set ADMIN_USERNAME, ADMIN_EMAIL and ADMIN_PASSWORD in .env before seeding the admin.');
        }

        DB::transaction(function () use ($username, $email, $password) {
            if (User::where('role', Role::Admin)->exists()) {
                return;
            }

            $user = new User(['username' => $username, 'email' => $email, 'password' => $password]);
            $user->role = Role::Admin;
            $user->status = UserStatus::Active;
            $user->save();

            $user->admin()->create(['full_name' => 'Club Admin']);
        });
    }
}
