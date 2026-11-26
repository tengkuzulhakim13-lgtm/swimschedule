<?php

namespace Tests\Feature\Admin;

use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Member;
use App\Models\Swimmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F4: the admin edits, deactivates, activates and deletes instructors and members, never the admin account. */
class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_admin_edits_a_members_details(): void
    {
        $member = $this->member();

        $this->asAdmin()->get(route('admin.users.edit', $member))->assertOk()->assertSee('value="Aisha"', false);
        $this->asAdmin()->put(route('admin.users.update', $member), $this->details($member, ['last_name' => 'binti Rahim', 'phone' => '019-1112222', 'emergency_contact' => 'Rahim']))
            ->assertRedirect(route('admin.users.index'));

        $member->refresh();
        $this->assertSame('Aisha binti Rahim', $member->member->full_name);
        $this->assertSame('019-1112222', $member->phone);
        $this->assertSame('Rahim', $member->member->emergency_contact);
    }

    public function test_the_admin_edits_an_instructors_bio(): void
    {
        $instructor = $this->instructor();

        $this->asAdmin()->put(route('admin.users.update', $instructor), $this->details($instructor, ['bio' => 'Lifeguard and coach']));

        $this->assertSame('Lifeguard and coach', $instructor->instructor->fresh()->bio);
    }

    public function test_the_email_must_stay_unique(): void
    {
        $member = $this->member();
        $other = $this->member();

        $this->asAdmin()->put(route('admin.users.update', $member), $this->details($member, ['email' => $other->email]))
            ->assertSessionHasErrors('email');
    }

    public function test_there_is_no_way_to_make_an_account_an_admin(): void
    {
        $member = $this->member();
        $this->admin();
        $adminsBefore = User::where('role', Role::Admin)->count();

        $this->asAdmin()->put(route('admin.users.update', $member), $this->details($member, [
            'role' => 'admin', 'status' => 'inactive', 'username' => 'boss', 'admin_slot' => 1,
        ]))->assertSessionHasNoErrors();

        $member->refresh();
        $this->assertSame(Role::Member, $member->role);
        $this->assertSame(UserStatus::Active, $member->status);
        $this->assertNotSame('boss', $member->username);
        $this->assertSame($adminsBefore, User::where('role', Role::Admin)->count());
        $this->assertStringNotContainsString('name="role"', $this->asAdmin()->get(route('admin.users.edit', $member))->getContent());
    }

    public function test_deactivate_blocks_the_user_and_activate_lets_them_back_in(): void
    {
        $instructor = $this->instructor();

        $this->asAdmin()->post(route('admin.users.deactivate', $instructor))->assertSessionHas('status');
        $this->assertSame(UserStatus::Inactive, $instructor->fresh()->status);
        $this->assertSame(InstructorStatus::Inactive, $instructor->instructor->fresh()->status);
        $this->actingAs($instructor->fresh())->get(route('instructor.dashboard'))->assertRedirect(route('account.inactive'));

        $this->asAdmin()->post(route('admin.users.activate', $instructor))->assertSessionHas('status');
        $this->assertSame(UserStatus::Active, $instructor->fresh()->status);
        $this->assertSame(InstructorStatus::Active, $instructor->instructor->fresh()->status);
        $this->actingAs($instructor->fresh())->get(route('instructor.dashboard'))->assertOk();
    }

    public function test_deleting_an_account_without_history_removes_it_and_its_profile(): void
    {
        $member = $this->member();
        $memberId = $member->member->id;
        $member->member->swimmers()->make(['full_name' => 'Kid', 'date_of_birth' => '2018-01-01'])
            ->forceFill(['skill_level_id' => Swimmer::factory()->create()->skill_level_id])->save();

        $this->asAdmin()->delete(route('admin.users.destroy', $member))->assertRedirect(route('admin.users.index'))->assertSessionHas('status');

        $this->assertModelMissing($member);
        $this->assertNull(Member::find($memberId));
        $this->assertSame(0, Swimmer::where('member_id', $memberId)->count());
    }

    public function test_an_instructor_with_classes_cannot_be_deleted(): void
    {
        $session = ClassSession::factory()->create();
        $user = $session->instructor->user;

        $this->asAdmin()->from(route('admin.users.index'))->delete(route('admin.users.destroy', $user))
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'Deactivate it instead'));

        $this->assertModelExists($user);
        $this->assertModelExists($session->instructor);
    }

    public function test_a_member_whose_swimmer_has_bookings_cannot_be_deleted(): void
    {
        $user = Booking::factory()->create()->swimmer->member->user;

        $this->asAdmin()->delete(route('admin.users.destroy', $user))->assertSessionHas('error');

        $this->assertModelExists($user);
    }

    public function test_delete_asks_for_confirmation_first(): void
    {
        $member = $this->member();

        $html = $this->asAdmin()->get(route('admin.users.index'))->getContent();

        $this->assertMatchesRegularExpression('#<button type="button"[^>]*x-on:click="open = true"[^>]*>Delete</button>#', $html);
        $this->assertMatchesRegularExpression('#data-confirm-dialog.*?Delete Aisha Rahman\?.*?action="'.preg_quote(route('admin.users.destroy', $member), '#').'".*?name="_method" value="DELETE"#s', $html);
    }

    public function test_the_admin_account_cannot_be_edited_deactivated_activated_or_deleted(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.users.edit', $admin))->assertForbidden();
        $this->put(route('admin.users.update', $admin), $this->details($admin, ['email' => 'new@swimschedule.test']))->assertForbidden();
        $this->post(route('admin.users.deactivate', $admin))->assertForbidden();
        $this->post(route('admin.users.activate', $admin))->assertForbidden();
        $this->delete(route('admin.users.destroy', $admin))->assertForbidden();

        $admin->refresh();
        $this->assertModelExists($admin);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertNotSame('new@swimschedule.test', $admin->email);
    }

    public function test_status_actions_only_fit_the_current_status(): void
    {
        $active = $this->member();

        $this->asAdmin()->post(route('admin.users.activate', $active))->assertForbidden();
        $active->forceFill(['status' => UserStatus::Inactive])->save();
        $this->asAdmin()->post(route('admin.users.deactivate', $active))->assertForbidden();
    }

    /** @param  array<string, mixed>  $overrides */
    private function details(User $user, array $overrides = []): array
    {
        return [...['first_name' => 'Aisha', 'last_name' => 'Rahman', 'email' => $user->email, 'phone' => $user->phone], ...$overrides];
    }

    private function member(): User
    {
        $user = User::factory()->telegramLinked()->create();
        $user->member()->create(['full_name' => 'Aisha Rahman']);

        return $user;
    }

    private function instructor(): User
    {
        $user = User::factory()->instructor()->telegramLinked()->create();
        $user->instructor()->create(['full_name' => 'Daniel Lim', 'status' => InstructorStatus::Active]);

        return $user;
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin());
    }

    private function admin(): User
    {
        return User::where('role', Role::Admin)->first() ?? User::factory()->admin()->telegramLinked()->create();
    }
}
