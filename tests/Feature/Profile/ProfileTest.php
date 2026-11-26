<?php

namespace Tests\Feature\Profile;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** E1: profile page for every role; personal information only ever edits the signed-in user. */
class ProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_every_role_sees_its_own_profile_page_with_a_linked_sidebar_item(): void
    {
        foreach ([Role::Admin, Role::Instructor, Role::Member] as $role) {
            $user = $this->userWithProfile($role, 'Nur Aisha binti Ahmad');

            $html = $this->actingAs($user)->get(route('profile.show'))->assertOk()->getContent();

            $this->assertStringContainsString('My profile', $html);
            $this->assertStringContainsString('value="Nur"', $html);
            $this->assertStringContainsString('value="Aisha binti Ahmad"', $html);
            $this->assertStringContainsString($user->email, $html);
            $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('profile'), '#').'"\s+aria-current="page"#', $html, "{$role->value}: Profile is not the active link.");
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('profile.show'))->assertRedirect(route('login'));
        $this->put(route('profile.update'), [])->assertRedirect(route('login'));
    }

    public function test_updating_name_and_phone_saves(): void
    {
        $user = $this->userWithProfile(Role::Member, 'Aisha Rahman');

        $this->actingAs($user)->put(route('profile.update'), $this->details($user, [
            'first_name' => 'Aisha', 'last_name' => 'binti Rahim', 'phone' => '019-8765432', 'emergency_contact' => 'Rahim 012-1112222',
        ]))->assertRedirect(route('profile.show'))->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('019-8765432', $user->phone);
        $this->assertSame('Aisha binti Rahim', $user->member->full_name);
        $this->assertSame('Rahim 012-1112222', $user->member->emergency_contact);
    }

    public function test_instructor_and_admin_names_save_on_their_own_profile_tables(): void
    {
        $instructor = $this->userWithProfile(Role::Instructor, 'Old Name');
        $this->actingAs($instructor)->put(route('profile.update'), $this->details($instructor, ['first_name' => 'Hakim', 'last_name' => 'Zul', 'bio' => 'Ten years coaching']));
        $this->assertSame('Hakim Zul', $instructor->instructor->fresh()->full_name);
        $this->assertSame('Ten years coaching', $instructor->instructor->fresh()->bio);

        $admin = $this->userWithProfile(Role::Admin, 'Club Admin');
        $this->actingAs($admin)->put(route('profile.update'), $this->details($admin, ['first_name' => 'Head', 'last_name' => 'Admin', 'email' => 'head@swimschedule.test']));
        $this->assertSame('Head Admin', $admin->admin->fresh()->full_name);
        $this->assertSame('head@swimschedule.test', $admin->fresh()->email);
    }

    public function test_email_must_stay_unique_but_the_users_own_email_is_allowed(): void
    {
        $other = User::factory()->create(['email' => 'taken@swimschedule.test']);
        $user = $this->userWithProfile(Role::Member, 'Aisha Rahman');

        $this->actingAs($user)->put(route('profile.update'), $this->details($user, ['email' => 'taken@swimschedule.test']))
            ->assertSessionHasErrors('email');
        $this->assertNotSame($other->email, $user->fresh()->email);

        $this->actingAs($user)->put(route('profile.update'), $this->details($user, ['phone' => '011-2223333']))
            ->assertSessionHasNoErrors();
    }

    public function test_role_status_and_username_cannot_be_changed_through_the_form(): void
    {
        $user = $this->userWithProfile(Role::Member, 'Aisha Rahman');
        $username = $user->username;

        $this->actingAs($user)->put(route('profile.update'), $this->details($user, [
            'role' => 'admin', 'status' => 'inactive', 'username' => 'hacker', 'admin_slot' => 1,
        ]))->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertSame(Role::Member, $user->role);
        $this->assertSame(UserStatus::Active, $user->status);
        $this->assertSame($username, $user->username);
        $this->assertSame(0, User::where('role', Role::Admin)->count());
        $this->assertNull($user->admin);
    }

    public function test_the_username_is_shown_read_only(): void
    {
        $user = $this->userWithProfile(Role::Member, 'Aisha Rahman');

        $html = $this->actingAs($user)->get(route('profile.show'))->getContent();

        $this->assertStringContainsString('data-username>'.$user->username.'<', $html);
        $this->assertStringNotContainsString('name="username"', $html);
        $this->assertStringNotContainsString('name="role"', $html);
        $this->assertStringNotContainsString('name="status"', $html);
    }

    public function test_only_the_matching_role_field_is_shown_and_saved(): void
    {
        $member = $this->userWithProfile(Role::Member, 'Aisha Rahman');
        $this->assertStringNotContainsString('name="bio"', $this->actingAs($member)->get(route('profile.show'))->getContent());

        $instructor = $this->userWithProfile(Role::Instructor, 'Hakim Zul');
        $html = $this->actingAs($instructor)->get(route('profile.show'))->getContent();
        $this->assertStringContainsString('name="bio"', $html);
        $this->assertStringNotContainsString('name="emergency_contact"', $html);
    }

    /** @param  array<string, mixed>  $overrides */
    private function details(User $user, array $overrides = []): array
    {
        return [...['first_name' => 'Aisha', 'last_name' => 'Rahman', 'email' => $user->email, 'phone' => $user->phone], ...$overrides];
    }

    private function userWithProfile(Role $role, string $name): User
    {
        $factory = User::factory()->telegramLinked();

        $user = match ($role) {
            Role::Admin => User::where('role', Role::Admin)->first() ?? $factory->admin()->create(),
            Role::Instructor => $factory->instructor()->create(),
            Role::Member => $factory->create(),
        };

        match ($role) {
            Role::Admin => $user->admin()->updateOrCreate([], ['full_name' => $name]),
            Role::Instructor => $user->instructor()->create(['full_name' => $name, 'status' => 'active']),
            Role::Member => $user->member()->create(['full_name' => $name]),
        };

        return $user->fresh();
    }
}
