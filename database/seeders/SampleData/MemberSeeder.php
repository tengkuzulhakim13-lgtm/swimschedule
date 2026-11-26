<?php

namespace Database\Seeders\SampleData;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Five member accounts with 1 to 2 swimmers each (8 swimmers). "priya" is still pending
 * approval, so she also has an expired login code and an expired Telegram link token.
 */
class MemberSeeder extends Seeder
{
    /** username => [full name, phone, status, swimmers [name, date of birth, skill level]] */
    public const MEMBERS = [
        'farah' => ['Farah Aziz', '013-2220001', UserStatus::Active, [
            ['Nur Aina', '2016-04-02', 'Intermediate'], ['Adam Aziz', '2018-09-14', 'Beginner'],
        ]],
        'kumar' => ['Kumar Raj', '013-2220002', UserStatus::Active, [
            ['Arjun Kumar', '2015-01-20', 'Intermediate'],
        ]],
        'mei' => ['Tan Mei Ling', '013-2220003', UserStatus::Active, [
            ['Tan Mei Xin', '2017-06-08', 'Beginner'], ['Tan Jun Wei', '2013-11-30', 'Advanced'],
        ]],
        'hafiz' => ['Hafiz Ismail', '013-2220004', UserStatus::Active, [
            ['Hafiz Ismail', '1990-03-12', 'Beginner'], ['Aisyah Hafiz', '2019-02-25', 'Beginner'],
        ]],
        'priya' => ['Priya Nair', '013-2220005', UserStatus::Pending, [
            ['Kavya Nair', '2017-08-17', 'Beginner'],
        ]],
    ];

    public function run(): void
    {
        foreach (self::MEMBERS as $username => [$name, $phone, $status, $swimmers]) {
            $user = SampleAccount::create($username, $phone, Role::Member, $status);
            $member = $user->member()->create(['full_name' => $name, 'emergency_contact' => $phone]);

            foreach ($swimmers as [$swimmer, $dateOfBirth, $level]) {
                $member->swimmers()->create([
                    'full_name' => $swimmer,
                    'date_of_birth' => $dateOfBirth,
                    'skill_level_id' => SkillLevel::where('name', $level)->value('id'),
                ]);
            }
        }

        $this->addExpiredCodes(SampleAccount::find('priya'));
    }

    private function addExpiredCodes(User $user): void
    {
        $otp = $user->loginOtps()->create([
            'code_hash' => Hash::make(Str::random(16)),
            'expires_at' => now()->subDay(),
        ]);
        $otp->forceFill(['attempts' => 1, 'consumed_at' => now()->subDay()])->save();

        $user->telegramLinkTokens()->create([
            'token_hash' => hash('sha256', Str::random(40)),
            'expires_at' => now()->subHours(2),
        ]);
    }
}
