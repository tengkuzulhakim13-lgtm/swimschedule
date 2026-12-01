<?php

namespace Tests\Feature\Auth;

use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use App\Services\Messaging\DevInboxSender;
use App\Services\Messaging\MessageSender;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class TelegramLinkTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        // The dev-only routes need the local environment; Laravel only skips CSRF in "testing".
        $this->app['env'] = 'local';
        $this->withoutMiddleware(PreventRequestForgery::class);
    }

    public function test_after_sign_up_the_page_shows_the_username_and_not_linked_yet(): void
    {
        config(['services.telegram.bot_username' => 'SwimScheduleBot']);

        $this->signUp()->assertRedirect(route('telegram.link'));

        $response = $this->get(route('telegram.link'))
            ->assertOk()
            ->assertSee('nur.aina')
            ->assertSee('Not linked yet')
            ->assertSee('https://t.me/SwimScheduleBot?start=', false)
            ->assertSee('Simulate link');

        preg_match('#\?start=([A-Za-z0-9]+)#', $response->getContent(), $match);
        $token = TelegramLinkToken::sole();
        $this->assertSame(hash('sha256', $match[1]), $token->token_hash, 'Only the hash of the token may be stored.');
        $this->assertNotSame($match[1], $token->token_hash);
        $this->assertTrue($token->expires_at->between(now()->addMinutes(14), now()->addMinutes(15)));
    }

    public function test_without_a_bot_the_page_explains_the_link_is_not_available(): void
    {
        config(['services.telegram.bot_username' => null]);
        $this->signUp();

        $this->get(route('telegram.link'))->assertSee('The Telegram bot is not set up yet');
        $this->assertSame(0, TelegramLinkToken::count());
    }

    public function test_the_simulated_link_sets_the_linked_time_and_sends_a_confirmation(): void
    {
        $this->signUp();

        $this->post(route('telegram.simulate'))->assertRedirect(route('telegram.link'));

        $user = User::where('username', 'nur.aina')->sole();
        $this->assertNotNull($user->telegram_linked_at);
        $this->assertSame('dev-'.$user->id, $user->telegram_chat_id);
        $this->get(route('telegram.link'))->assertSee('Linked on')->assertSee('wait for the admin to approve');

        $this->get(route('dev.messages'))
            ->assertOk()
            ->assertSee('dev-'.$user->id)
            ->assertSee('Telegram is now linked to your account (nur.aina)');
        $this->assertGuest();
    }

    public function test_an_account_without_telegram_is_told_to_link_before_logging_in(): void
    {
        User::factory()->create(['username' => 'farah']);

        $this->post(route('login.store'), ['login' => 'farah', 'password' => 'password'])
            ->assertRedirect(route('telegram.link'))
            ->assertSessionHas('status', 'Link Telegram before you log in. Your login codes are sent there.');

        $this->get(route('telegram.link'))->assertSee('farah')->assertSee('Not linked yet');
        $this->assertGuest();
    }

    public function test_the_link_page_needs_a_pending_account(): void
    {
        $this->get(route('telegram.link'))->assertRedirect(route('login'));
        $this->post(route('telegram.simulate'))->assertNotFound();
    }

    public function test_the_dev_inbox_and_simulate_link_are_not_found_in_production(): void
    {
        $this->signUp();
        $this->app['env'] = 'production';

        $this->get(route('dev.messages'))->assertNotFound();
        $this->post(route('telegram.simulate'))->assertNotFound();
        $this->get(route('telegram.link'))->assertOk()->assertDontSee('Simulate link');
        $this->assertNull(User::where('username', 'nur.aina')->sole()->telegram_linked_at);
    }

    public function test_the_dev_inbox_sender_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->assertFalse(app(DevInboxSender::class)->send('123', 'secret 123456'));
        $this->assertSame([], app(DevInbox::class)->messages());
    }

    public function test_messages_are_never_written_to_the_log(): void
    {
        Log::spy();

        app(MessageSender::class)->send('dev-1', 'Your login code is 123456');

        Log::shouldNotHaveReceived('info');
        Log::shouldNotHaveReceived('debug');
        Log::shouldNotHaveReceived('log');
        $this->assertSame('Your login code is 123456', app(DevInbox::class)->messages()[0]['text']);
    }

    public function test_the_dev_inbox_keeps_the_newest_messages_for_a_few_minutes(): void
    {
        $inbox = app(DevInbox::class);
        foreach (range(1, 55) as $n) {
            $inbox->push('dev-1', "message {$n}");
        }

        $this->assertCount(50, $inbox->messages());
        $this->assertSame('message 55', $inbox->messages()[0]['text']);

        $this->travel(config('swimschedule.dev_inbox_minutes') + 1)->minutes();
        $this->assertSame([], $inbox->messages());
    }

    private function signUp()
    {
        return $this->post(route('register.store'), [
            'first_name' => 'Nur',
            'last_name' => 'Aina',
            'email' => 'nur.aina@example.test',
            'phone' => '012-3456789',
            'role' => 'member',
            'password' => 'Str0ng!pass',
            'password_confirmation' => 'Str0ng!pass',
        ]);
    }
}
