<?php

namespace Database\Seeders\SampleData;

use App\Enums\InstructorStatus;
use App\Enums\LeaveStatus;
use App\Enums\Role;
use Illuminate\Database\Seeder;

/**
 * Three active instructors with certifications (one expiring soon) and two leave requests
 * (one pending, one approved). Availability is added with the sessions.
 */
class InstructorSeeder extends Seeder
{
    /** username => [full name, phone, bio, certifications [name, issued days ago, expires in days]] */
    public const INSTRUCTORS = [
        'aisha' => ['Aisha Rahman', '012-1110001', 'Head coach for beginners and young swimmers.', [
            ['Lifeguard', 365, 365], ['Swim Coach Level 2', 200, 900],
        ]],
        'daniel' => ['Daniel Lim', '012-1110002', 'Stroke technique and personal coaching.', [
            ['Lifeguard', 300, 430], ['First Aid and CPR', 700, 20],
        ]],
        'siti' => ['Siti Nurhaliza', '012-1110003', 'Competitive squad and endurance training.', [
            ['Swim Coach Level 1', 500, 600],
        ]],
    ];

    public function run(): void
    {
        foreach (self::INSTRUCTORS as $username => [$name, $phone, $bio, $certifications]) {
            $user = SampleAccount::create($username, $phone, Role::Instructor);
            $instructor = $user->instructor()->create(['full_name' => $name, 'bio' => $bio, 'status' => InstructorStatus::Active]);

            foreach ($certifications as [$certificate, $issuedDaysAgo, $expiresInDays]) {
                $instructor->certifications()->create([
                    'name' => $certificate,
                    'issued_date' => today()->subDays($issuedDaysAgo),
                    'expiry_date' => today()->addDays($expiresInDays),
                ]);
            }
        }

        $this->addLeave('daniel', today()->addWeeks(3), today()->addWeeks(3)->addDays(2), 'Family trip', LeaveStatus::Pending);
        $this->addLeave('siti', today()->subWeeks(2), today()->subWeeks(2), 'Medical appointment', LeaveStatus::Approved);
    }

    private function addLeave(string $username, $start, $end, string $reason, LeaveStatus $status): void
    {
        SampleAccount::find($username)->instructor->leaveRequests()
            ->make(['start_date' => $start->toDateString(), 'end_date' => $end->toDateString(), 'reason' => $reason])
            ->forceFill(['status' => $status])
            ->save();
    }
}
