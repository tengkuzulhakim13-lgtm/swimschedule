<?php

namespace Tests\Feature\Admin;

use App\Enums\AnnouncementAudience;
use App\Enums\Role;
use App\Models\Announcement;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F15: publish, edit and delete announcements; each appears only for its audience. */
class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_new_announcement_appears_for_the_chosen_audience_only(): void
    {
        $member = User::factory()->create();
        $instructor = User::factory()->instructor()->create();

        $this->asAdmin()->post(route('admin.announcements.store'), $this->form(['title' => 'Coaches only', 'audience' => 'instructors']))
            ->assertRedirect(route('admin.announcements.index'));
        $this->asAdmin()->post(route('admin.announcements.store'), $this->form(['title' => 'Parents only', 'audience' => 'members']));
        $this->asAdmin()->post(route('admin.announcements.store'), $this->form(['title' => 'Everybody', 'audience' => 'all']));

        $this->actingAs($instructor)->get(route('notifications.index'))->assertSee('Coaches only')->assertSee('Everybody')->assertDontSee('Parents only');
        $this->actingAs($member)->get(route('notifications.index'))->assertSee('Parents only')->assertSee('Everybody')->assertDontSee('Coaches only');
    }

    public function test_the_admin_is_stored_as_the_author_and_no_telegram_message_is_sent(): void
    {
        User::factory()->telegramLinked()->create();

        $this->asAdmin()->post(route('admin.announcements.store'), $this->form(['event_date' => '2026-12-20']));

        $announcement = Announcement::sole();
        $this->assertSame($this->admin()->admin->id, $announcement->admin_id);
        $this->assertSame(AnnouncementAudience::All, $announcement->audience);
        $this->assertSame('2026-12-20', $announcement->event_date->toDateString());
        $this->assertSame([], app(DevInbox::class)->messages());
    }

    public function test_validation(): void
    {
        $this->asAdmin()->post(route('admin.announcements.store'), [])->assertSessionHasErrors(['title', 'message', 'audience']);
        $this->asAdmin()->post(route('admin.announcements.store'), $this->form(['audience' => 'admins']))->assertSessionHasErrors('audience');
        $this->asAdmin()->post(route('admin.announcements.store'), $this->form(['event_date' => 'soon']))->assertSessionHasErrors('event_date');
        $this->assertSame(0, Announcement::count());
    }

    public function test_editing_an_announcement_works(): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Old title', 'audience' => AnnouncementAudience::All, 'event_date' => '2026-12-01']);

        $this->asAdmin()->get(route('admin.announcements.edit', $announcement))->assertOk()->assertSee('value="Old title"', false);
        $this->asAdmin()->put(route('admin.announcements.update', $announcement), $this->form(['title' => 'New title', 'audience' => 'instructors', 'event_date' => null]))
            ->assertRedirect(route('admin.announcements.index'));

        $announcement->refresh();
        $this->assertSame('New title', $announcement->title);
        $this->assertSame(AnnouncementAudience::Instructors, $announcement->audience);
        $this->assertNull($announcement->event_date);
        $this->actingAs(User::factory()->create())->get(route('notifications.index'))->assertDontSee('New title');
    }

    public function test_deleting_asks_first_and_removes_it(): void
    {
        $announcement = Announcement::factory()->create(['title' => 'Pool closed']);

        $html = $this->asAdmin()->get(route('admin.announcements.index'))->getContent();
        $this->assertMatchesRegularExpression('#data-confirm-dialog.*?Delete Pool closed\?.*?action="'.preg_quote(route('admin.announcements.destroy', $announcement), '#').'".*?value="DELETE"#s', $html);

        $this->asAdmin()->delete(route('admin.announcements.destroy', $announcement))->assertRedirect(route('admin.announcements.index'));
        $this->assertModelMissing($announcement);
    }

    public function test_the_list_shows_audience_event_date_and_status_and_escapes_text(): void
    {
        Announcement::factory()->create(['title' => '<b>Bold</b>', 'audience' => AnnouncementAudience::Members, 'event_date' => today()->subDay()->toDateString()]);
        Announcement::factory()->create(['title' => 'Upcoming', 'audience' => AnnouncementAudience::All, 'event_date' => today()->addWeek()->toDateString()]);

        $html = $this->asAdmin()->get(route('admin.announcements.index'))->getContent();

        $this->assertStringContainsString('&lt;b&gt;Bold&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Bold</b>', $html);
        $this->assertMatchesRegularExpression('#Bold.*?Users<.*?Past#s', $html);
        $this->assertMatchesRegularExpression('#Upcoming.*?All users.*?Active#s', $html);
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/announcements'), '#').'"\s+aria-current="page"#', $this->asAdmin()->get(route('admin.announcements.index'))->getContent());
    }

    private function form(array $overrides = []): array
    {
        return [...['title' => 'Pool maintenance', 'message' => "Pool B is closed.\nClasses move to Pool C.", 'event_date' => null, 'audience' => 'all'], ...$overrides];
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin());
    }

    private function admin(): User
    {
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();
        $admin->admin ?? $admin->admin()->create(['full_name' => 'Club Admin']);

        return $admin->fresh();
    }
}
