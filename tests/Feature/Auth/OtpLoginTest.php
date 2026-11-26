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

/** D5: a correct password sends a one-time code; only a correct, fresh, unused code logs in. */
class OtpLoginTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->freezeSecond();
        $this->user = User::factory()->telegramLinked()->create(['username' => 'farah']);
    }

    public function test_a_correct_password_sends_a_hashed_code_and_shows_the_otp_page(): void
    {
        $this->passwordStep()->assertRedirect(route('otp.show'));

        $otp = LoginOtp::sole();
        $code = $this->codeFromInbox();
        $this->assertSame(OtpPurpose::Login, $otp->purpose);
        $this->assertNotSame($code, $otp->code_hash);
        $this->assertTrue(Hash::check($code, $otp->code_hash));
        $this->assertTrue($otp->expires_at->equalTo(now()->addSeconds(config('swimschedule.otp_expiry_seconds'))));
        $this->assertSame($this->user->telegram_chat_id, app(DevInbox::class)->messages()[0]['chat_id']);
        $this->assertGuest();

        $this->get(route('otp.show'))
            ->assertOk()
            ->assertSee('Verify your account')
            ->assertSee('Code expires in')
            ->assertSee('01:00')
            ->assertSee('Resend code');
        $this->assertSame(6, substr_count($this->get(route('otp.show'))->getContent(), 'name="code[]"'));
    }

    public function test_a_correct_code_logs_the_user_in(): void
    {
        $this->passwordStep();

        $this->enter($this->codeFromInbox())->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($this->user);
        $this->get(route('dashboard'))->assertRedirect(route('member.dashboard'));
    }

    public function test_a_wrong_code_does_not_log_in(): void
    {
        $this->passwordStep();

        $this->enter($this->wrong($this->codeFromInbox()))
            ->assertSessionHasErrors(['code' => 'That code is not right. You have 4 tries left.']);

        $this->assertGuest();
    }

    public function test_a_code_older_than_the_expiry_is_rejected(): void
    {
        $this->passwordStep();
        $code = $this->codeFromInbox();

        $this->travel(config('swimschedule.otp_expiry_seconds') + 1)->seconds();

        $this->enter($code)->assertSessionHasErrors(['code' => 'This code has expired. Request a new code.']);
        $this->assertGuest();
    }

    public function test_a_code_is_still_accepted_just_before_it_expires(): void
    {
        $this->passwordStep();
        $code = $this->codeFromInbox();

        $this->travel(config('swimschedule.otp_expiry_seconds') - 1)->seconds();

        $this->enter($code)->assertRedirect(route('dashboard'));
    }

    public function test_a_used_code_cannot_be_used_again(): void
    {
        $this->passwordStep();
        $code = $this->codeFromInbox();
        $this->enter($code);
        auth()->logout();

        $this->withSession(['auth.pending_user_id' => $this->user->id]);
        $this->enter($code)->assertSessionHasErrors(['code' => 'This code can no longer be used. Request a new code.']);
        $this->assertGuest();
    }

    public function test_five_wrong_tries_lock_the_code_even_for_the_right_code(): void
    {
        $this->passwordStep();
        $code = $this->codeFromInbox();

        foreach (range(1, 4) as $try) {
            $this->enter($this->wrong($code))->assertSessionHasErrors('code');
        }
        $this->enter($this->wrong($code))->assertSessionHasErrors(['code' => 'Too many wrong tries for this code. Request a new code.']);

        $this->enter($code)->assertSessionHasErrors(['code' => 'Too many wrong tries for this code. Request a new code.']);
        $this->assertGuest();
        $this->assertSame(5, LoginOtp::sole()->attempts);
    }

    public function test_a_new_code_makes_the_old_one_invalid(): void
    {
        $this->passwordStep();
        $old = $this->codeFromInbox();

        $this->travel(31)->seconds();
        $this->post(route('otp.resend'))->assertRedirect(route('otp.show'));

        $this->enter($old)->assertSessionHasErrors('code');
        $this->enter($this->codeFromInbox())->assertRedirect(route('dashboard'));
    }

    public function test_the_code_page_needs_the_password_step_first(): void
    {
        $this->get(route('otp.show'))->assertRedirect(route('login'));
        $this->post(route('otp.verify'), ['code' => str_split('123456')])->assertRedirect(route('login'));
        $this->post(route('otp.resend'))->assertRedirect(route('login'));
        $this->assertSame(0, LoginOtp::count());
    }

    public function test_six_digits_are_required(): void
    {
        $this->passwordStep();

        $this->enter('12a45')->assertSessionHasErrors(['code' => 'Enter all 6 digits of the code.']);
        $this->post(route('otp.verify'), [])->assertSessionHasErrors('code');
    }

    public function test_wrong_passwords_and_unknown_accounts_still_get_the_same_message_and_no_code(): void
    {
        foreach (['farah', 'nobody'] as $login) {
            $this->post(route('login.store'), ['login' => $login, 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => 'These login details do not match our records.']);
        }

        $this->assertSame(0, LoginOtp::count());
        $this->assertSame([], app(DevInbox::class)->messages());
    }

    public function test_codes_are_never_logged(): void
    {
        Log::spy();

        $this->passwordStep();
        $this->enter($this->codeFromInbox());

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
        Log::shouldNotHaveReceived('log');
    }

    public function test_a_pending_account_with_a_correct_code_lands_on_the_waiting_page(): void
    {
        $this->user->forceFill(['status' => 'pending'])->save();
        $this->passwordStep();

        $this->enter($this->codeFromInbox())->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('account.pending'));
    }

    private function passwordStep()
    {
        return $this->post(route('login.store'), ['login' => 'farah', 'password' => 'password']);
    }

    private function enter(string $code)
    {
        return $this->from(route('otp.show'))->post(route('otp.verify'), ['code' => str_split($code)]);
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
