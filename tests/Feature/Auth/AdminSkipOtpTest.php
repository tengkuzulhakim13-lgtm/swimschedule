<?php

namespace Tests\Feature\Auth;

use App\Models\LoginOtp;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** ADMIN_SKIP_OTP: the admin may skip the one-time code, only in the local environment; nobody else ever. */
class AdminSkipOtpTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        // Laravel skips the CSRF check only in "testing"; these tests also run as local and production.
        $this->withoutMiddleware(PreventRequestForgery::class);
        Http::fake();
        $this->admin = User::factory()->admin()->telegramLinked()->create(['username' => 'admin']);
    }

    public function test_the_switch_is_off_by_default(): void
    {
        $this->assertFalse(config('swimschedule.admin_skip_otp'));
        $this->app['env'] = 'local';

        $this->login('admin')->assertRedirect(route('otp.show'));

        $this->assertGuest();
        $this->assertSame(1, LoginOtp::count());
    }

    public function test_switch_on_in_local_logs_the_admin_in_without_a_code(): void
    {
        $this->switchOn('local');
        $this->startSession();
        $before = session()->getId();

        $this->login('admin')->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->admin);
        $this->assertNotSame($before, session()->getId(), 'the session id is renewed');
        $this->assertSame(0, LoginOtp::count());
        $this->assertSame([], app(DevInbox::class)->messages());
        Http::assertNothingSent();
        $this->get(route('dashboard'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_switch_on_in_local_works_for_the_admin_without_telegram_linked(): void
    {
        $this->admin->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();
        $this->switchOn('local');

        $this->login('admin')->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->admin);
    }

    public function test_instructors_and_members_still_need_the_code(): void
    {
        User::factory()->instructor()->telegramLinked()->create(['username' => 'coach']);
        User::factory()->telegramLinked()->create(['username' => 'farah']);
        $this->switchOn('local');

        foreach (['coach', 'farah'] as $username) {
            $this->login($username)->assertRedirect(route('otp.show'));
            $this->assertGuest();
        }
        $this->assertSame(2, LoginOtp::count());
    }

    public function test_the_switch_is_ignored_outside_local(): void
    {
        foreach (['production', 'testing', 'staging'] as $env) {
            $this->switchOn($env);
            $this->travel(1)->minutes(); // past the resend wait

            $this->login('admin')->assertRedirect(route('otp.show'));
            $this->assertGuest();
        }
        // (outside local and testing the dev inbox refuses to deliver, so the code itself is withdrawn: J4)
    }

    public function test_a_wrong_password_still_fails_the_same_way(): void
    {
        $this->switchOn('local');

        $this->from(route('login'))->post(route('login.store'), ['login' => 'admin', 'password' => 'wrong-password'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors(['login' => 'These login details do not match our records.']);

        $this->assertGuest();
        $this->assertSame(0, LoginOtp::count());
    }

    private function switchOn(string $env): void
    {
        config(['swimschedule.admin_skip_otp' => true]);
        $this->app['env'] = $env;
    }

    private function login(string $username): TestResponse
    {
        return $this->post(route('login.store'), ['login' => $username, 'password' => 'password']);
    }
}
