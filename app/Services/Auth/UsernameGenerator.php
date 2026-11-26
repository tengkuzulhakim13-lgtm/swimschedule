<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Str;

/**
 * Makes a unique username from an email address: "Farah.Aziz@x.com" becomes "farah.aziz",
 * then "farah.aziz2", "farah.aziz3", ... if it is taken. Sign-up has no username field.
 */
class UsernameGenerator
{
    public function fromEmail(string $email): string
    {
        $base = Str::of(Str::before($email, '@'))->lower()->replaceMatches('/[^a-z0-9._]/', '')->trim('._')->limit(40, '')->value();
        $base = $base === '' ? 'user' : $base;

        $candidate = $base;
        for ($suffix = 2; User::where('username', $candidate)->exists(); $suffix++) {
            $candidate = $base.$suffix;
        }

        return $candidate;
    }
}
