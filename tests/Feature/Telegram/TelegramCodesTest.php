<?php

namespace Tests\Feature\Telegram;

use App\Enums\OtpPurpose;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** J4: login and reset codes go through the Telegram sender; a failed send is shown, withdrawn and can be resent. */
class TelegramCodesTest extends TestCase
{
    use RefreshDatabase;

    private const OK = ['ok' => true, 'result' => ['message_id' => 1]];

    private const BLOCKED = ['ok' => false, 'error_code' => 403, 'description' => 'Forbidden'];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->freezeSecond();
        config(['services.telegram.bot_token' => '000000:test-token-not-real', 'services.telegram.sender' => 'telegram']);
        $this->user = User::factory()->telegramLinked()->create(['username' => 'farah', 'email' => 'farah@example.com', 'telegram_chat_id' => '880011']);
    }

    public function test_the_login_code_is_sent_to_the_users_telegram_chat_and_works_once(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(self::OK)]);

        $this->passwordStep()->assertRedirect(route('otp.show'))->assertSessionHasNoErrors();

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/sendMessage')
            && $request['chat_id'] === '880011' && str_contains($request['text'], 'login code'));
        $code = $this->lastCode();
        $this->enter($code)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);

        // single use: the same code cannot log in again
        $this->post(route('logout'));
        $this->passwordStep();
        $this->travel(31)->seconds();
        $this->enter($code)->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_login_code_expires_after_60_seconds(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(self::OK)]);
        $this->passwordStep();
        $code = $this->lastCode();

        $this->travel(61)->seconds();

        $this->enter($code)->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_failed_send_is_shown_uses_no_limit_and_can_be_resent(): void
    {
        Http::fakeSequence('api.telegram.org/*')->push(self::BLOCKED, 403)->push(self::OK);

        $this->followingRedirects()->post(route('login.store'), ['login' => 'farah', 'password' => 'password'])
            ->assertOk()->assertSee('We could not send the code to your Telegram just now');
        $this->assertSame(0, LoginOtp::count(), 'the unsent code is withdrawn');
        $this->assertSame(0, app(OtpService::class)->secondsUntilNextCode($this->user, OtpPurpose::Login), 'no wait after a failed send');

        $this->post(route('otp.resend'))->assertRedirect(route('otp.show'))->assertSessionHasNoErrors();

        $this->enter($this->lastCode())->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_failed_sends_do_not_use_up_the_hourly_limit(): void
    {
        $sequence = Http::fakeSequence('api.telegram.org/*');
        foreach (range(1, config('swimschedule.otp_max_per_hour') + 1) as $ignored) {
            $sequence->push(self::BLOCKED, 403);
        }
        $sequence->push(self::OK);

        $this->passwordStep()->assertSessionHasErrors('resend');
        foreach (range(1, config('swimschedule.otp_max_per_hour')) as $ignored) {
            $this->post(route('otp.resend'))->assertSessionHasErrors('resend');
        }

        $this->post(route('otp.resend'))->assertSessionHasNoErrors();
        $this->assertSame(1, LoginOtp::count());
    }

    public function test_a_failed_resend_keeps_the_earlier_code_working(): void
    {
        Http::fakeSequence('api.telegram.org/*')->push(self::OK)->push(self::BLOCKED, 403);
        $this->passwordStep();
        $code = $this->lastCode();

        $this->travel(31)->seconds();
        $this->post(route('otp.resend'))->assertSessionHasErrors('resend');

        $this->enter($code)->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_the_reset_code_goes_to_telegram_and_a_failed_send_gives_the_same_neutral_answer(): void
    {
        Http::fakeSequence('api.telegram.org/*')->push(self::BLOCKED, 403)->push(self::OK);
        $neutral = 'If an account with this email has Telegram linked, we sent a 6-digit code to it.';

        $failed = $this->post(route('password.code'), ['email' => 'farah@example.com']);
        $unknown = $this->post(route('password.code'), ['email' => 'nobody@example.com']);
        foreach ([$failed, $unknown] as $answer) {
            $answer->assertRedirect(route('password.request'))->assertSessionHasNoErrors()->assertSessionHas('status', $neutral);
        }
        $this->assertSame(0, LoginOtp::count(), 'the unsent code is withdrawn, so asking again works');

        $this->post(route('password.code'), ['email' => 'farah@example.com'])->assertSessionHasNoErrors();
        Http::assertSent(fn (Request $request) => $request['chat_id'] === '880011' && str_contains($request['text'], 'reset code'));

        $this->post(route('password.update'), ['code' => $this->lastCode(), 'password' => 'NewPassword!2026', 'password_confirmation' => 'NewPassword!2026'])
            ->assertRedirect(route('login'));
        $this->assertTrue(Hash::check('NewPassword!2026', $this->user->fresh()->password));
    }

    public function test_an_unknown_email_never_calls_telegram(): void
    {
        Http::fake();

        $this->post(route('password.code'), ['email' => 'nobody@example.com'])->assertSessionHasNoErrors();

        Http::assertNothingSent();
    }

    private function passwordStep(): TestResponse
    {
        return $this->post(route('login.store'), ['login' => 'farah', 'password' => 'password']);
    }

    private function enter(string $code): TestResponse
    {
        return $this->from(route('otp.show'))->post(route('otp.verify'), ['code' => str_split($code)]);
    }

    /** The 6-digit code from the newest message sent to Telegram. */
    private function lastCode(): string
    {
        $request = collect(Http::recorded())->map(fn (array $pair) => $pair[0])->last();
        preg_match('/\b(\d{6})\b/', $request['text'], $match);

        return $match[1];
    }
}
