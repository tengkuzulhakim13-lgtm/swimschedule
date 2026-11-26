<?php

namespace Database\Seeders;

use Database\Seeders\SampleData\AnnouncementSeeder;
use Database\Seeders\SampleData\AttendanceWalkthroughSeeder;
use Database\Seeders\SampleData\ClassSessionSeeder;
use Database\Seeders\SampleData\EnrolmentSeeder;
use Database\Seeders\SampleData\FinishedEnrolmentSeeder;
use Database\Seeders\SampleData\InstructorSeeder;
use Database\Seeders\SampleData\MemberSeeder;
use Database\Seeders\SampleData\NotificationSeeder;
use Database\Seeders\SampleData\ReferenceDataSeeder;
use Database\Seeders\SampleData\SettingsSeeder;
use Database\Seeders\SampleData\TodaySessionSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Development sample data for every screen (never run in production). Needs the admin
 * (AdminSeeder) first. All sample accounts share config('swimschedule.sample_password').
 */
class SampleDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->call([
            ReferenceDataSeeder::class,
            InstructorSeeder::class,
            MemberSeeder::class,
            ClassSessionSeeder::class,
            FinishedEnrolmentSeeder::class,
            EnrolmentSeeder::class,
            TodaySessionSeeder::class,
            AttendanceWalkthroughSeeder::class,
            AnnouncementSeeder::class,
            NotificationSeeder::class,
            SettingsSeeder::class,
        ]));
    }
}
