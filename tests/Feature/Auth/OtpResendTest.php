<?php

namespace Tests\Feature\Auth;

use App\Models\LoginOtp;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D6: a new code at most every 30 seconds and at most 5 an hour, with the seconds left shown. */
class OtpResendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->freezeSecond();
        User::factory()->telegramLinked()->create(['username' => 'farah']);
    }

    public function test_asking_for_a_new_code_too_quickly_is_refused_with_the_seconds_left(): void
    {
        $this->passwordStep();
        $this->travel(10)->seconds();

        $this->post(route('otp.resend'))
            ->assertRedirect(route('otp.show'))
            ->assertSessionHasErrors(['resend' => 'Please wait 20 seconds before requesting a new code.']);

        $this->assertSame(1, LoginOtp::count());
        $this->followingRedirects()->post(route('otp.resend'))->assertSee('Please wait 20 seconds before requesting a new code.');
    }

    public function test_the_current_code_still_works_while_waiting(): void
    {
        $this->passwordStep();
        $code = $this->codeFromInbox();
        $this->post(route('otp.resend'))->assertSessionHasErrors('resend');

        $this->enter($code)->assertRedirect(route('dashboard'));
    }

    public function test_after_thirty_seconds_a_new_code_is_sent_and_the_old_one_stops_working(): void
    {
        $this->passwordStep();
        $old = $this->codeFromInbox();
        $this->travel(30)->seconds();

        $this->post(route('otp.resend'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'A new code has been sent to your Telegram.');

        $this->assertSame(2, LoginOtp::count());
        $this->enter($old)->assertSessionHasErrors('code');
        $this->enter($this->codeFromInbox())->assertRedirect(route('dashboard'));
    }

    public function test_no_more_than_five_codes_an_hour(): void
    {
        $this->passwordStep();
        foreach (range(1, 4) as $resend) {
            $this->travel(31)->seconds();
            $this->post(route('otp.resend'))->assertSessionHasNoErrors();
        }

        $this->travel(31)->seconds(); // 155 seconds after the first code
        $this->post(route('otp.resend'))
            ->assertSessionHasErrors(['resend' => 'Please wait 3445 seconds before requesting a new code.']);
        $this->assertSame(5, LoginOtp::count());

        $this->travel(3445)->seconds();
        $this->post(route('otp.resend'))->assertSessionHasNoErrors();
        $this->assertSame(6, LoginOtp::count());
    }

    public function test_password_logins_count_toward_the_limit(): void
    {
        $this->passwordStep()->assertSessionHasNoErrors();

        $this->passwordStep()
            ->assertRedirect(route('otp.show'))
            ->assertSessionHasErrors(['resend' => 'Please wait 30 seconds before requesting a new code.']);
        $this->assertSame(1, LoginOtp::count());
        $this->assertGuest();
    }

    public function test_the_page_shows_the_resend_wait(): void
    {
        $this->passwordStep();
        $this->travel(12)->seconds();

        $this->get(route('otp.show'))->assertOk()->assertSee('countdown(18)', false);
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
}
