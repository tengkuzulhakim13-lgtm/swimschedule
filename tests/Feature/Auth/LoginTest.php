<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const GENERIC_ERROR = 'These login details do not match our records.';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_login_page_asks_for_username_or_email_and_password_only(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Username or email')
            ->assertSee('name="password"', false)
            ->assertDontSee('name="role"', false)
            ->assertSee('Sign up');
    }

    public function test_a_wrong_password_shows_an_error_and_does_not_log_in(): void
    {
        $user = User::factory()->telegramLinked()->create(['username' => 'farah']);

        $this->from(route('login'))
            ->post(route('login.store'), ['login' => 'farah', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => self::GENERIC_ERROR])
            ->assertSessionHasInput('login', 'farah')
            ->assertSessionMissing('_old_input.password');

        $this->assertGuest();
        $this->assertNotNull($user);
    }

    public function test_an_unknown_account_gets_exactly_the_same_error(): void
    {
        $this->from(route('login'))
            ->post(route('login.store'), ['login' => 'nobody@example.test', 'password' => 'whatever'])
            ->assertSessionHasErrors(['login' => self::GENERIC_ERROR]);

        $this->assertGuest();
    }

    public function test_username_and_email_both_pass_the_password_step_without_logging_in(): void
    {
        User::factory()->telegramLinked()->create(['username' => 'farah', 'email' => 'farah@example.test']);

        foreach (['farah', 'farah@example.test'] as $login) {
            $this->post(route('login.store'), ['login' => $login, 'password' => 'password'])
                ->assertRedirect(route('login'))
                ->assertSessionHasNoErrors()
                ->assertSessionHas('status', 'Password accepted. The one-time code step comes next (D5).');

            $this->assertGuest();
        }
    }

    public function test_both_fields_are_required(): void
    {
        $this->post(route('login.store'), [])->assertSessionHasErrors(['login', 'password']);
    }

    public function test_login_attempts_are_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['login' => 'farah', 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => self::GENERIC_ERROR]);
        }

        $this->post(route('login.store'), ['login' => 'farah', 'password' => 'wrong'])
            ->assertSessionHasErrors('login');

        $this->assertMatchesRegularExpression('/^Too many attempts\. Try again in \d+ seconds\.$/', session('errors')->first('login'));
    }
}
