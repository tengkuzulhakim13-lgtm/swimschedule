<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Password step of the login. It never logs anyone in (that happens only after the
 * one-time code, D5) and takes the same time whether or not the account exists, so the
 * login page cannot be used to find out which usernames or emails are registered.
 */
class LoginService
{
    /** A bcrypt hash of a random value nobody knows; checked when the account does not exist. */
    private const DUMMY_HASH = '$2y$12$a/Wx2rG1N/Pl3XrhpXm00.rXO4gRITqaVJ74Gh1zejAfstpeUPtAW';

    /** The account for these credentials, or null (unknown account and wrong password look the same). */
    public function check(string $login, string $password): ?User
    {
        $column = str_contains($login, '@') ? 'email' : 'username';
        $user = User::where($column, trim($login))->first();

        $valid = Hash::check($password, $user?->password ?? self::DUMMY_HASH);

        return $user !== null && $valid ? $user : null;
    }
}
