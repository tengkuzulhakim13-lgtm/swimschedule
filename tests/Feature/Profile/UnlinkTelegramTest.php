<?php

namespace Tests\Feature\Profile;

use App\Models\Admin;
use App\Models\Instructor;
use App\Models\TelegramLinkToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Unlink Telegram on the profile page (approved addition): password required, only the signed-in account, one farewell message. */
class UnlinkTelegramTest extends TestCase
{
    use RefreshDatabase;

    private const CHAT = '4455667788';

    private User $user;

    /** @var list<string> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.telegram.bot_token' => '000000:test-token-not-real', 'services.telegram.sender' => 'telegram']);
        Event::listen(MessageLogged::class, fn (MessageLogged $log) => $this->logged[] = $log->message.' '.json_encode($log->context));
        $this->user = User::factory()->create(['username' => 'farah', 'telegram_chat_id' => self::CHAT, 'telegram_linked_at' => now()]);
    }

    public function test_unlinking_clears_the_chat_and_unused_tokens_and_keeps_the_user_logged_in(): void
    {
        $this->telegramAnswers(true);
        $unused = $this->user->telegramLinkTokens()->create(['token_hash' => hash('sha256', 'a'), 'expires_at' => now()->addMinutes(10)]);
        $used = $this->user->telegramLinkTokens()->create(['token_hash' => hash('sha256', 'b'), 'expires_at' => now()->addMinutes(10)]);
        $used->forceFill(['used_at' => now()])->save();

        $this->unlink('password')->assertRedirect(route('profile.show'))->assertSessionHas('status', 'Telegram was unlinked.');

        $this->user->refresh();
        $this->assertNull($this->user->telegram_chat_id);
        $this->assertNull($this->user->telegram_linked_at);
        $this->assertFalse(TelegramLinkToken::whereKey($unused->id)->exists());
        $this->assertTrue(TelegramLinkToken::whereKey($used->id)->exists());
        $this->assertAuthenticatedAs($this->user);
        $this->get(route('profile.show'))->assertOk()->assertSee('Not linked')->assertSee('Link Telegram')->assertDontSee('Unlink Telegram');
    }

    public function test_a_wrong_or_missing_password_is_refused_and_nothing_changes(): void
    {
        $this->telegramAnswers(true);
        $this->unlink('wrong-password')
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasErrors(['unlink_password' => 'Your current password is not right.'])
            ->assertSessionMissing('_old_input.unlink_password');
        $this->unlink('')->assertSessionHasErrors(['unlink_password' => 'Enter your current password to unlink Telegram.']);

        $this->assertSame(self::CHAT, $this->user->fresh()->telegram_chat_id);
        $this->assertNotNull($this->user->fresh()->telegram_linked_at);
        Http::assertNothingSent();
    }

    public function test_another_users_account_is_never_touched(): void
    {
        $this->telegramAnswers(true);
        $other = User::factory()->create(['telegram_chat_id' => '9988', 'telegram_linked_at' => now()]);

        $this->assertSame([], Route::getRoutes()->getByName('profile.telegram.unlink')->parameterNames(), 'no account id in the route');
        $this->unlink('password', ['user_id' => $other->id, 'id' => $other->id]);

        $this->assertSame('9988', $other->fresh()->telegram_chat_id);
        $this->assertNull($this->user->fresh()->telegram_chat_id);
    }

    public function test_a_guest_is_refused(): void
    {
        $this->telegramAnswers(true);
        $this->post(route('profile.telegram.unlink'), ['unlink_password' => 'password'])->assertRedirect(route('login'));

        $this->assertSame(self::CHAT, $this->user->fresh()->telegram_chat_id);
    }

    public function test_only_linked_accounts_see_the_button_for_every_role(): void
    {
        $this->telegramAnswers(true);
        $linked = [
            Admin::factory()->create()->user,
            Instructor::factory()->create()->user,
            $this->user,
        ];

        foreach ($linked as $account) {
            $account->forceFill(['telegram_chat_id' => '77'.$account->id, 'telegram_linked_at' => now()])->save();
            $this->actingAs($account)->get(route('profile.show'))->assertOk()
                ->assertSee('Unlink Telegram')->assertSee(route('profile.telegram.unlink'), false);
        }

        $unlinked = User::factory()->create();
        $this->actingAs($unlinked)->get(route('profile.show'))->assertOk()
            ->assertDontSee('Unlink Telegram')->assertDontSee(route('profile.telegram.unlink'), false);
    }

    public function test_the_farewell_message_is_sent_once_to_the_old_chat(): void
    {
        $this->telegramAnswers(true);
        $this->unlink('password');
        $this->unlink('password'); // already unlinked: nothing more is sent

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['chat_id'] === self::CHAT
            && $r['text'] === 'SwimSchedule: Telegram was unlinked from your SwimSchedule account.');
    }

    public function test_a_failing_send_still_unlinks(): void
    {
        $this->telegramAnswers(false);

        $this->unlink('password')->assertRedirect(route('profile.show'))->assertSessionHas('status', 'Telegram was unlinked.');

        $this->assertNull($this->user->fresh()->telegram_linked_at);
        Http::assertSentCount(1); // the send really was tried and refused
    }

    public function test_after_unlinking_the_next_login_needs_relinking(): void
    {
        $this->telegramAnswers(true);
        $this->unlink('password');
        $this->post(route('logout'));

        $this->post(route('login.store'), ['login' => 'farah', 'password' => 'password'])->assertRedirect(route('telegram.link'));
        $this->assertGuest();
    }

    public function test_the_chat_id_password_and_message_are_never_logged(): void
    {
        $this->telegramAnswers(false); // a failure is logged (status only)
        $this->unlink('wrong-password');
        $this->unlink('password');

        $this->assertNotEmpty($this->logged);
        foreach ($this->logged as $line) {
            foreach ([self::CHAT, 'wrong-password', 'unlinked from your'] as $secret) {
                $this->assertStringNotContainsString($secret, $line);
            }
        }
    }

    public function test_unlinking_is_rate_limited(): void
    {
        $this->telegramAnswers(true);
        foreach (range(1, 6) as $ignored) {
            $this->unlink('wrong-password')->assertRedirect();
        }

        $this->unlink('wrong-password')->assertTooManyRequests();
    }

    private function telegramAnswers(bool $ok): void
    {
        Http::fake(['api.telegram.org/*' => $ok ? Http::response(['ok' => true, 'result' => []]) : Http::response(['ok' => false, 'error_code' => 403], 403)]);
    }

    private function unlink(string $password, array $extra = []): TestResponse
    {
        return $this->actingAs($this->user)->from(route('profile.show'))
            ->post(route('profile.telegram.unlink'), ['unlink_password' => $password, ...$extra]);
    }
}
