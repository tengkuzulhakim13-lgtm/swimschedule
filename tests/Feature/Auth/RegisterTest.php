<?php

namespace Tests\Feature\Auth;

use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_sign_up_page_offers_only_instructor_and_user(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSee('Create your account')
            ->assertSee('<option value="instructor"', false)
            ->assertSee('<option value="member"', false)
            ->assertDontSee('<option value="admin"', false)
            ->assertSee('a number and a symbol');
    }

    public function test_a_user_signs_up_as_a_pending_member_and_goes_to_link_telegram(): void
    {
        $this->post(route('register.store'), $this->form(['role' => 'member']))
            ->assertRedirect(url('/register/telegram'))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'nur.aina@example.test')->sole();
        $this->assertSame(Role::Member, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertSame('nur.aina', $user->username);
        $this->assertSame('012-3456789', $user->phone);
        $this->assertNull($user->telegram_linked_at);
        $this->assertNotSame('Str0ng!pass', $user->password);
        $this->assertTrue(Hash::check('Str0ng!pass', $user->password));
        $this->assertSame('Nur Aina', $user->member->full_name);
        $this->assertSame($user->id, session('auth.pending_user_id'));
        $this->assertGuest();
    }

    public function test_an_instructor_signs_up_with_an_inactive_instructor_profile(): void
    {
        $this->post(route('register.store'), $this->form(['role' => 'instructor', 'email' => 'coach@example.test']))
            ->assertRedirect(url('/register/telegram'));

        $user = User::where('email', 'coach@example.test')->sole();
        $this->assertSame(Role::Instructor, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
        $this->assertSame(InstructorStatus::Inactive, $user->instructor->status);
        $this->assertNull($user->member);
    }

    public function test_the_admin_role_and_unknown_roles_are_rejected(): void
    {
        foreach (['admin', 'superuser', ''] as $role) {
            $this->post(route('register.store'), $this->form(['role' => $role]))->assertSessionHasErrors('role');
        }

        $this->assertSame(0, User::count());
    }

    public function test_a_weak_password_is_rejected(): void
    {
        foreach (['Sh0rt!', 'alllowercase1!', 'NoNumbers!!', 'NoSymbol123'] as $weak) {
            $this->post(route('register.store'), $this->form(['password' => $weak, 'password_confirmation' => $weak]))
                ->assertSessionHasErrors('password');
        }

        $this->post(route('register.store'), $this->form(['password_confirmation' => 'Different1!']))->assertSessionHasErrors('password');
        $this->assertSame(0, User::count());
    }

    public function test_required_fields_a_duplicate_email_and_a_bad_phone_are_rejected(): void
    {
        User::factory()->create(['email' => 'nur.aina@example.test']);

        $this->post(route('register.store'), [])->assertSessionHasErrors(['first_name', 'last_name', 'email', 'phone', 'role', 'password']);
        $this->post(route('register.store'), $this->form())->assertSessionHasErrors('email');
        $this->post(route('register.store'), $this->form(['email' => 'new@example.test', 'phone' => 'call me']))->assertSessionHasErrors('phone');
        $this->assertSame(1, User::count());
    }

    public function test_a_taken_username_gets_a_number(): void
    {
        User::factory()->create(['username' => 'nur.aina']);

        $this->post(route('register.store'), $this->form())->assertSessionHasNoErrors();

        $this->assertTrue(User::where('username', 'nur.aina2')->exists());
    }

    public function test_the_account_is_not_kept_when_the_profile_cannot_be_saved(): void
    {
        DB::statement('DROP TABLE members');

        try {
            $this->withoutExceptionHandling()->post(route('register.store'), $this->form());
            $this->fail('Sign-up should have failed without a members table.');
        } catch (QueryException) {
            $this->assertSame(0, User::count(), 'The user row must be rolled back with the profile.');
        }
    }

    public function test_the_member_and_instructor_profiles_link_to_the_new_account(): void
    {
        $this->post(route('register.store'), $this->form());
        $this->post(route('register.store'), $this->form(['role' => 'instructor', 'email' => 'coach@example.test']));

        $this->assertSame(1, Member::count());
        $this->assertSame(1, Instructor::count());
    }

    public function test_sign_up_is_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('register.store'), $this->form(['role' => 'admin']));
        }

        $this->post(route('register.store'), $this->form())->assertSessionHasErrors('email');
        $this->assertMatchesRegularExpression('/^Too many attempts/', session('errors')->first('email'));
        $this->assertSame(0, User::count());
    }

    /** A valid sign-up form with the given changes. */
    private function form(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Nur',
            'last_name' => 'Aina',
            'email' => 'nur.aina@example.test',
            'phone' => '012-3456789',
            'role' => 'member',
            'password' => 'Str0ng!pass',
            'password_confirmation' => 'Str0ng!pass',
        ], $overrides);
    }
}
