<?php

namespace Tests\Feature\Quality;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** I1: one shared flash component shows success and error messages in every layout, escaped. */
class FlashMessagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
    }

    public function test_the_guest_layout_shows_a_success_message_once_and_escaped(): void
    {
        $html = $this->withSession(['status' => '<b>Saved</b>'])->get(route('login'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-flash-success='));
        $this->assertStringContainsString('&lt;b&gt;Saved&lt;/b&gt;', $html);
        $this->assertStringNotContainsString('<b>Saved</b>', $html);
    }

    public function test_the_app_layout_shows_success_and_error_messages_escaped(): void
    {
        $member = Member::factory()->create();

        $html = $this->actingAs($member->user)->withSession(['status' => 'All good', 'error' => '<script>x</script>'])
            ->get(route('member.swimmers.index'))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'data-flash-success='));
        $this->assertSame(1, substr_count($html, 'data-flash-error='));
        $this->assertStringContainsString('All good', $html);
        $this->assertStringContainsString('&lt;script&gt;x&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>x</script>', $html);
        $this->assertMatchesRegularExpression('/role="alert"[^>]*>\s*&lt;script&gt;/', $html);
    }

    public function test_the_wizard_layout_shows_the_flash_too(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user)->withSession(['error' => 'Choose a swimmer first.'])
            ->get(route('member.book.package'))->assertOk()->assertSee('data-flash-error', false)->assertSee('Choose a swimmer first.');
    }

    public function test_a_failed_save_shows_an_error_summary_above_the_form(): void
    {
        $instructor = $this->instructor();

        $this->actingAs($instructor->user)->from(route('instructor.leave.index'))
            ->post(route('instructor.leave.store'), ['start_date' => '2026-12-20', 'end_date' => '2026-12-19'])
            ->assertRedirect(route('instructor.leave.index'));

        $this->actingAs($instructor->user)->get(route('instructor.leave.index'))
            ->assertSee('data-flash-error', false)->assertSee('Please check the messages below and try again.');
    }

    public function test_admin_approval_and_a_refused_delete_show_messages(): void
    {
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->telegramLinked()->create();
        $pending = User::factory()->pending()->create();
        $pending->member()->create(['full_name' => 'New Member']);
        $withHistory = Booking::factory()->create()->swimmer->member->user;

        $this->actingAs($admin)->from(route('admin.users.index'))->followingRedirects()
            ->post(route('admin.users.approve', $pending))
            ->assertSee('data-flash-success', false)->assertSee('is approved and can now log in.');

        $this->actingAs($admin)->from(route('admin.users.index'))->followingRedirects()
            ->delete(route('admin.users.destroy', $withHistory))
            ->assertSee('data-flash-error', false)->assertSee('cannot be deleted');
    }

    public function test_instructor_save_and_cancel_show_success_messages(): void
    {
        $instructor = $this->instructor();

        $this->actingAs($instructor->user)->followingRedirects()
            ->post(route('instructor.leave.store'), ['start_date' => '2026-12-19', 'end_date' => '2026-12-20'])
            ->assertSee('data-flash-success', false)->assertSee('Your leave request was sent and is pending.');

        $this->actingAs($instructor->user)->followingRedirects()
            ->post(route('instructor.leave.cancel', $instructor->leaveRequests()->sole()))
            ->assertSee('The leave request was cancelled.');
    }

    public function test_member_sign_up_and_swimmer_save_show_success_messages(): void
    {
        $member = Member::factory()->create();
        $level = SkillLevel::factory()->create();

        $this->actingAs($member->user)->followingRedirects()
            ->post(route('member.swimmers.store'), ['full_name' => 'Nur Aina', 'date_of_birth' => '2018-03-01', 'skill_level_id' => $level->id, 'emergency_contact' => '013-1111111'])
            ->assertSee('data-flash-success', false)->assertSee('Nur Aina was added.');

        auth()->logout();
        $this->post(route('register.store'), [
            'first_name' => 'Siti', 'last_name' => 'Aminah', 'email' => 'siti@example.com', 'phone' => '0123456789',
            'role' => 'member', 'password' => 'Secret#123', 'password_confirmation' => 'Secret#123', 'terms' => '1',
        ])->assertRedirect(route('telegram.link'))->assertSessionHas('status');
    }

    public function test_no_page_prints_session_messages_itself(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));

        foreach ($files as $file) {
            if ($file->isFile() && ! str_ends_with($file->getPathname(), 'flash.blade.php')) {
                $this->assertDoesNotMatchRegularExpression("/session\\('(status|error)'\\)/", file_get_contents($file->getPathname()), $file->getPathname());
            }
        }
    }

    private function instructor(): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Coach', 'status' => 'active']);
    }
}
