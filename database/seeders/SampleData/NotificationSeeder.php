<?php

namespace Database\Seeders\SampleData;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A few database notifications for each role so the notifications page can be checked.
 * Plain rows (the notification classes come later); data holds "title" and "message".
 */
class NotificationSeeder extends Seeder
{
    /** username => list of [title, message, minutes ago, read] */
    private const NOTIFICATIONS = [
        'farah' => [
            ['Booking confirmed', 'Nur Aina is booked for Saturday 9:00 AM with Aisha Rahman.', 2, false],
            ['Schedule changed', 'Adam Aziz\'s Friday class has moved to 5:00 PM.', 60, false],
            ['Payment received', 'RM 100.00 recorded for the Learn to Swim package.', 60 * 24, true],
            ['New announcement', 'Pool maintenance on Saturday', 60 * 24 * 3, true],
        ],
        'kumar' => [
            ['Class reminder', 'Arjun Kumar has a class tomorrow at 4:00 PM in Pool A.', 30, false],
        ],
        'aisha' => [
            ['New booking in your class', 'Nur Aina joined your Saturday 9:00 AM class.', 5, false],
            ['Class reminder', 'You teach tomorrow at 9:00 AM in Pool A.', 60 * 20, true],
        ],
        'admin' => [
            ['New registration', 'Priya Nair signed up and is waiting for approval.', 15, false],
            ['Payment proof uploaded', 'A member uploaded a proof of transfer to check.', 90, false],
        ],
    ];

    public function run(): void
    {
        foreach (self::NOTIFICATIONS as $username => $notifications) {
            $user = $username === 'admin' ? User::whereHas('admin')->sole() : SampleAccount::find($username);

            foreach ($notifications as [$title, $message, $minutesAgo, $read]) {
                $this->insert($user, $title, $message, now()->subMinutes($minutesAgo), $read);
            }
        }
    }

    private function insert(User $user, string $title, string $message, Carbon $at, bool $read): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\SampleNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['title' => $title, 'message' => $message]),
            'read_at' => $read ? $at->copy()->addMinute() : null,
            'created_at' => $at,
            'updated_at' => $at,
        ]);
    }
}
