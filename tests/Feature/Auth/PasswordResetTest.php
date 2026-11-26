<?php

namespace Tests\Feature\Auth;

use App\Enums\OtpPurpose;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

/** D7: reset password with a Telegram code, without revealing whether an email has an account. */
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const SENT = 'If an account with this email has Telegram linked, we sent a 6-digit code to it.';

    private const FAILED = 'That code is not right or is no longer valid. Request a new code.';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->freezeSecond();
        $this->user = User::factory()->telegramLinked()->create(['username' => 'farah', 'email' => 'farah@example.test']);
    }

    public function test_the_page_matches_the_two_figma_forms_and_login_links_to_it(): void
    {
        $this->get(route('login'))->assertSee('Forgot password?')->assertSee(route('password.request'));

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Reset your password')
            ->assertSee('Send code to Telegram')
            ->assertSee('Telegram code')
            ->assertSee('Update password')
            ->assertSee('Back to login');
    }

    public function test_a_valid_reset_changes_the_password_and_the_old_one_stops_working(): void
    {
        $this->requestCode('farah@example.test')->assertSessionHas('status', self::SENT);
        $this->assertSame(OtpPurpose::Reset, LoginOtp::sole()->purpose);

        $this->reset($this->codeFromInbox())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Your password has been changed. Log in with your new password.');

        $this->assertTrue(Hash::check('N3w!password', $this->user->fresh()->password));
        $this->assertSame(0, LoginOtp::where('purpose', OtpPurpose::Reset)->whereNull('consumed_at')->count());
        $this->assertGuest();

        $this->post(route('login.store'), ['login' => 'farah', 'password' => 'password'])
            ->assertSessionHasErrors(['login' => 'These login details do not match our records.']);
        $this->travel(31)->seconds();
        $this->post(route('login.store'), ['login' => 'farah', 'password' => 'N3w!password'])->assertRedirect(route('otp.show'));
    }

    public function test_wrong_expired_and_reused_codes_fail_with_the_same_message(): void
    {
        $this->requestCode('farah@example.test');
        $code = $this->codeFromInbox();

        $this->reset($this->wrong($code))->assertSessionHasErrors(['code' => self::FAILED]);

        $this->travel(config('swimschedule.otp_expiry_seconds') + 1)->seconds();
        $this->reset($code)->assertSessionHasErrors(['code' => self::FAILED]);

        $this->requestCode('farah@example.test');
        $fresh = $this->codeFromInbox();
        $this->reset($fresh)->assertRedirect(route('login'));
        $this->requestCode('farah@example.test', keepSession: true);
        $this->reset($fresh, 'An0ther!pass')->assertSessionHasErrors(['code' => self::FAILED]);

        $this->assertTrue(Hash::check('N3w!password', $this->user->fresh()->password));
    }

    public function test_an_unknown_email_gets_the_same_message_and_no_code(): void
    {
        $this->requestCode('nobody@example.test')->assertSessionHas('status', self::SENT);

        $this->assertSame(0, LoginOtp::count());
        $this->assertSame([], app(DevInbox::class)->messages());
        $this->reset('123456')->assertSessionHasErrors(['code' => self::FAILED]);
    }

    public function test_an_account_without_telegram_gets_the_same_message_and_no_code(): void
    {
        User::factory()->create(['email' => 'unlinked@example.test']);

        $this->requestCode('unlinked@example.test')->assertSessionHas('status', self::SENT);

        $this->assertSame(0, LoginOtp::count());
        $this->assertSame([], app(DevInbox::class)->messages());
    }

    public function test_the_resend_limits_apply_without_changing_the_message(): void
    {
        $this->requestCode('farah@example.test');
        $first = $this->codeFromInbox();

        $this->travel(10)->seconds();
        $this->requestCode('farah@example.test')->assertSessionHas('status', self::SENT);

        $this->assertSame(1, LoginOtp::count());
        $this->reset($first)->assertRedirect(route('login'));
    }

    public function test_five_wrong_codes_lock_the_reset_code(): void
    {
        $this->requestCode('farah@example.test');
        $code = $this->codeFromInbox();

        foreach (range(1, 5) as $try) {
            $this->reset($this->wrong($code))->assertSessionHasErrors('code');
        }

        $this->reset($code)->assertSessionHasErrors(['code' => self::FAILED]);
        $this->assertTrue(Hash::check('password', $this->user->fresh()->password));
    }

    public function test_a_login_code_cannot_reset_the_password(): void
    {
        $this->post(route('login.store'), ['login' => 'farah', 'password' => 'password']);
        $loginCode = $this->codeFromInbox();

        $this->withSession(['password_reset.email' => 'farah@example.test']);
        $this->reset($loginCode)->assertSessionHasErrors(['code' => self::FAILED]);
    }

    public function test_a_weak_password_is_rejected_and_a_code_is_needed_first(): void
    {
        $this->reset('123456')->assertSessionHasErrors(['code' => 'Enter your email and request a code first.']);

        $this->requestCode('farah@example.test');
        $this->reset($this->codeFromInbox(), 'weak')->assertSessionHasErrors('password');
    }

    public function test_reset_codes_are_never_logged(): void
    {
        Log::spy();

        $this->requestCode('farah@example.test');
        $this->reset($this->codeFromInbox());

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
        Log::shouldNotHaveReceived('log');
    }

    private function requestCode(string $email, bool $keepSession = false)
    {
        if ($keepSession) {
            $this->travel(31)->seconds();
        }

        return $this->from(route('password.request'))->post(route('password.code'), ['email' => $email]);
    }

    private function reset(string $code, string $password = 'N3w!password')
    {
        return $this->from(route('password.request'))->post(route('password.update'), [
            'code' => $code,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }

    private function codeFromInbox(): string
    {
        preg_match('/\b(\d{6})\b/', app(DevInbox::class)->messages()[0]['text'], $match);

        return $match[1];
    }

    private function wrong(string $code): string
    {
        return str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);
    }
}
