<?php

namespace Tests\Feature\Notifications;

use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/** E2: own notifications only, announcements by audience, and "Mark all as read" for the signed-in user only. */
class NotificationsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_user_only_sees_their_own_notifications(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->notify($me, 'Booking confirmed');
        $this->notify($other, 'Someone else\'s payment');

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertOk()
            ->assertSee('Booking confirmed')
            ->assertDontSee('Someone else\'s payment');
    }

    public function test_unread_notifications_are_marked_and_counted(): void
    {
        $me = User::factory()->create();
        $this->notify($me, 'Schedule changed');
        $this->notify($me, 'Payment received', read: true);

        $html = $this->actingAs($me)->get(route('notifications.index'))->getContent();

        $this->assertSame(1, preg_match_all('#data-unread\s*>#', $html));
        $this->assertMatchesRegularExpression('#data-unread\s*>.*?Schedule changed\s*<span class="sr-only">\(unread\)</span>#s', $html);
        $this->assertStringContainsString('1 unread', $html);
    }

    public function test_members_see_announcements_for_all_and_members_but_not_instructor_only_ones(): void
    {
        $this->announcements();

        $this->actingAs(User::factory()->create())->get(route('notifications.index'))
            ->assertSee('For everyone')
            ->assertSee('For members')
            ->assertDontSee('For instructors');
    }

    public function test_instructors_see_announcements_for_all_and_instructors_but_not_member_only_ones(): void
    {
        $this->announcements();

        $this->actingAs(User::factory()->instructor()->create())->get(route('notifications.index'))
            ->assertSee('For everyone')
            ->assertSee('For instructors')
            ->assertDontSee('For members');
    }

    public function test_the_admin_sees_every_announcement(): void
    {
        $this->announcements();
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('notifications.index'))
            ->assertSee('For everyone')
            ->assertSee('For instructors')
            ->assertSee('For members');
    }

    public function test_mark_all_as_read_only_touches_the_signed_in_users_rows(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->notify($me, 'Mine one');
        $this->notify($me, 'Mine two');
        $this->notify($other, 'Theirs');

        $this->actingAs($me)->post(route('notifications.read-all'))->assertRedirect(route('notifications.index'));

        $this->assertSame(0, $me->unreadNotifications()->count());
        $this->assertSame(1, $other->unreadNotifications()->count());
    }

    public function test_mark_all_as_read_is_a_post_and_needs_a_signed_in_user(): void
    {
        $this->actingAs(User::factory()->create())->get('/notifications/read-all')->assertMethodNotAllowed();

        auth()->logout();
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_the_announcements_item_is_now_a_link_for_instructors_and_members(): void
    {
        foreach ([User::factory()->create(), User::factory()->instructor()->create()] as $user) {
            $html = $this->actingAs($user)->get(route('notifications.index'))->getContent();

            $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('notifications'), '#').'"\s+aria-current="page"[^>]*>.*?data-nav-label>Announcements<#s', $html);
        }
    }

    public function test_message_text_is_escaped(): void
    {
        $me = User::factory()->create();
        $this->notify($me, '<script>alert(1)</script>');

        $this->actingAs($me)->get(route('notifications.index'))
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;', false);
    }

    private function notify(User $user, string $title, bool $read = false): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'App\Notifications\SampleNotification',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['title' => $title, 'message' => 'Details']),
            'read_at' => $read ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function announcements(): void
    {
        Announcement::factory()->create(['title' => 'For everyone', 'audience' => AnnouncementAudience::All]);
        Announcement::factory()->create(['title' => 'For instructors', 'audience' => AnnouncementAudience::Instructors]);
        Announcement::factory()->create(['title' => 'For members', 'audience' => AnnouncementAudience::Members]);
    }
}
