<?php

namespace App\Services\Auth;

use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Creates a new account and its role profile in one transaction. The role comes from a
 * fixed list (instructor or member, never admin) and the status is always pending: the
 * admin approves new accounts.
 */
class RegistrationService
{
    private const ROLES = ['instructor' => Role::Instructor, 'member' => Role::Member];

    public function __construct(private readonly UsernameGenerator $usernames) {}

    /**
     * @param  array{first_name: string, last_name: string, email: string, phone: string, role: string, password: string}  $data
     */
    public function register(array $data): User
    {
        $role = self::ROLES[$data['role']] ?? throw new InvalidArgumentException('Only instructor or member accounts can sign up.');
        $fullName = trim($data['first_name']).' '.trim($data['last_name']);

        return DB::transaction(function () use ($data, $role, $fullName) {
            $user = new User([
                'username' => $this->usernames->fromEmail($data['email']),
                'email' => $data['email'],
                'password' => $data['password'],
                'phone' => $data['phone'],
            ]);
            $user->role = $role;
            $user->status = UserStatus::Pending;
            $user->save();

            match ($role) {
                Role::Instructor => $user->instructor()->create(['full_name' => $fullName, 'status' => InstructorStatus::Inactive]),
                Role::Member => $user->member()->create(['full_name' => $fullName]),
            };

            return $user;
        });
    }
}
