<?php

namespace Database\Seeders\SampleData;

use App\Enums\AnnouncementAudience;
use App\Models\Admin;
use Illuminate\Database\Seeder;

/** Four announcements from the admin: one for everyone, one for instructors, two for members. */
class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Admin::sole();
        $announcements = [
            [AnnouncementAudience::All, 'Pool maintenance on Saturday', 'Pool B is closed for cleaning this Saturday morning. Classes move to Pool C.', today()->next('Saturday')],
            [AnnouncementAudience::Instructors, 'Coaches meeting', 'Monthly coaches meeting after the last class on Friday.', today()->next('Friday')],
            [AnnouncementAudience::Members, 'Bring a water bottle', 'Please make sure every swimmer brings a labelled water bottle to class.', null],
            [AnnouncementAudience::Members, 'New evening time slots', 'Extra slots from 6 PM are now available for booking.', null],
        ];

        foreach ($announcements as [$audience, $title, $message, $eventDate]) {
            $admin->announcements()->create([
                'audience' => $audience,
                'title' => $title,
                'message' => $message,
                'event_date' => $eventDate?->toDateString(),
            ]);
        }
    }
}
