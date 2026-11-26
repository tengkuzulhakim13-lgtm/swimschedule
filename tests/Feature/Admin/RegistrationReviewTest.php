<?php

namespace Tests\Feature\Admin;

use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F3: approve and reject pending registrations. */
class RegistrationReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_approving_makes_the_user_active_and_able_to_log_in(): void
    {
        $member = $this->pendingMember();

        $this->actingAs($this->admin())->post(route('admin.users.approve', $member))->assertSessionHas('status');
        $this->assertSame(UserStatus::Active, $member->fresh()->status);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['login' => $member->username, 'password' => 'password'])->assertRedirect(route('otp.show'));
        preg_match('/\b(\d{6})\b/', collect(app(DevInbox::class)->messages())->firstWhere(fn ($m) => str_contains($m['text'], 'code'))['text'], $code);
        $this->post(route('otp.verify'), ['code' => str_split($code[1])]);

        $this->assertAuthenticatedAs($member);
        $this->get(route('dashboard'))->assertRedirect(route('member.dashboard'));
        $this->get(route('member.dashboard'))->assertOk();
    }

    public function test_approving_an_instructor_also_activates_the_instructor_profile(): void
    {
        $instructor = User::factory()->pending()->instructor()->create();
        $instructor->instructor()->create(['full_name' => 'New Coach', 'status' => InstructorStatus::Inactive]);

        $this->actingAs($this->admin())->post(route('admin.users.approve', $instructor));

        $this->assertSame(UserStatus::Active, $instructor->fresh()->status);
        $this->assertSame(InstructorStatus::Active, $instructor->instructor->fresh()->status);
    }

    public function test_rejecting_keeps_the_user_blocked(): void
    {
        $member = $this->pendingMember();

        $this->actingAs($this->admin())->post(route('admin.users.reject', $member))->assertSessionHas('status');

        $member->refresh();
        $this->assertSame(UserStatus::Inactive, $member->status);
        $this->actingAs($member)->get(route('member.dashboard'))->assertRedirect(route('account.inactive'));
    }

    public function test_rejecting_an_instructor_keeps_the_profile_inactive(): void
    {
        $instructor = User::factory()->pending()->instructor()->create();
        $instructor->instructor()->create(['full_name' => 'New Coach', 'status' => InstructorStatus::Inactive]);

        $this->actingAs($this->admin())->post(route('admin.users.reject', $instructor));

        $this->assertSame(InstructorStatus::Inactive, $instructor->instructor->fresh()->status);
    }

    public function test_a_linked_user_is_told_through_telegram_and_an_unlinked_one_is_not(): void
    {
        $linked = $this->pendingMember();
        $unlinked = User::factory()->pending()->create();

        $this->actingAs($this->admin())->post(route('admin.users.approve', $linked));
        $this->post(route('admin.users.reject', $unlinked));

        $messages = app(DevInbox::class)->messages();
        $this->assertCount(1, $messages);
        $this->assertSame($linked->telegram_chat_id, $messages[0]['chat_id']);
        $this->assertStringContainsString('approved', $messages[0]['text']);
    }

    public function test_only_pending_accounts_can_be_approved_or_rejected(): void
    {
        $active = User::factory()->create();

        $this->actingAs($this->admin())->post(route('admin.users.approve', $active))->assertForbidden();
        $this->post(route('admin.users.reject', $active))->assertForbidden();
        $this->assertSame(UserStatus::Active, $active->fresh()->status);
    }

    public function test_the_admin_account_cannot_be_approved_or_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.users.reject', $admin))->assertForbidden();
        $this->assertSame(UserStatus::Active, $admin->fresh()->status);
    }

    public function test_the_list_shows_approve_and_reject_only_for_pending_accounts(): void
    {
        $pending = $this->pendingMember();
        $active = User::factory()->create();

        $html = $this->actingAs($this->admin())->get(route('admin.users.index'))->getContent();

        $this->assertStringContainsString(route('admin.users.approve', $pending), $html);
        $this->assertStringContainsString(route('admin.users.reject', $pending), $html);
        $this->assertStringNotContainsString(route('admin.users.approve', $active), $html);
    }

    private function pendingMember(): User
    {
        $user = User::factory()->pending()->telegramLinked()->create();
        $user->member()->create(['full_name' => 'New Member']);

        return $user;
    }

    private function admin(): User
    {
        return User::where('role', Role::Admin)->first() ?? User::factory()->admin()->telegramLinked()->create();
    }
}
