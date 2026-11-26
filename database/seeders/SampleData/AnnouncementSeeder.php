<?php

namespace Database\Seeders\SampleData;

use App\Enums\AnnouncementAudience;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Three announcements from the admin and one unread database notification for a member. */
class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Admin::sole();
        $announcements = [
            [AnnouncementAudience::All, 'Pool maintenance on Saturday', 'Pool B is closed for cleaning this Saturday morning. Classes move to Pool C.', today()->next('Saturday')],
            [AnnouncementAudience::Instructors, 'Coaches meeting', 'Monthly coaches meeting after the last class on Friday.', today()->next('Friday')],
            [AnnouncementAudience::Members, 'Bring a water bottle', 'Please make sure every swimmer brings a labelled water bottle to class.', null],
        ];

        foreach ($announcements as [$audience, $title, $message, $eventDate]) {
            $admin->announcements()->create([
                'audience' => $audience,
                'title' => $title,
                'message' => $message,
                'event_date' => $eventDate?->toDateString(),
            ]);
        }

        $this->notify(SampleAccount::find('farah'), $admin->announcements()->first());
    }

    /** A plain database notification row; the notification classes come with Phase I. */
    private function notify(User $user, $announcement): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\AnnouncementPosted',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['announcement_id' => $announcement->id, 'title' => $announcement->title]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
