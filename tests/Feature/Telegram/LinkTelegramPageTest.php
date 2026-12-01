<?php

namespace Tests\Feature\Telegram;

use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Services\Auth\PendingAccount;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** J3: the real Link Telegram page (deep link, linked on refresh), Simulate only locally, and telegram:set-webhook. */
class LinkTelegramPageTest extends TestCase
{
    use RefreshDatabase;

    private const FAKE_TOKEN = '000000:test-token-not-real';

    private const SECRET = 'test-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['services.telegram.bot_username' => 'SwimScheduleBot', 'services.telegram.webhook_secret' => self::SECRET]);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => true])]);
    }

    public function test_the_page_shows_a_fresh_deep_link_and_stores_only_a_hashed_token(): void
    {
        $user = $this->pendingUser();

        $first = $this->linkToken();
        $second = $this->linkToken();

        $this->assertNotSame($first, $second, 'each visit gives a fresh link');
        $this->assertSame(hash('sha256', $second), $user->telegramLinkTokens()->whereNull('used_at')->sole()->token_hash);
        $this->assertSame(0, TelegramLinkToken::where('token_hash', $second)->count());
    }

    public function test_pressing_start_in_telegram_links_the_account_and_the_page_shows_linked_on_refresh(): void
    {
        $user = $this->pendingUser();
        $token = $this->linkToken();

        $this->postJson(route('webhooks.telegram'), [
            'update_id' => 1,
            'message' => ['text' => "/start {$token}", 'chat' => ['id' => 424242, 'type' => 'private']],
        ], ['X-Telegram-Bot-Api-Secret-Token' => self::SECRET])->assertOk();

        $this->get(route('telegram.link'))->assertOk()->assertSee('Linked on')->assertDontSee('Not linked yet')->assertDontSee('t.me/', false);
        $this->assertSame('424242', $user->fresh()->telegram_chat_id);
    }

    public function test_without_a_bot_username_the_page_keeps_the_not_set_up_note(): void
    {
        config(['services.telegram.bot_username' => '']);
        $this->pendingUser();

        $this->get(route('telegram.link'))->assertOk()->assertSee('The Telegram bot is not set up yet')->assertDontSee('t.me/', false);
        $this->assertSame(0, TelegramLinkToken::count());
    }

    public function test_simulate_is_offered_only_locally_with_the_dev_inbox(): void
    {
        $this->pendingUser();
        $this->withoutMiddleware(PreventRequestForgery::class);

        $this->app['env'] = 'local';
        $this->get(route('telegram.link'))->assertSee('Simulate link');

        config(['services.telegram.bot_token' => self::FAKE_TOKEN, 'services.telegram.sender' => 'telegram']);
        $this->get(route('telegram.link'))->assertDontSee('Simulate link');
        $this->post(route('telegram.simulate'))->assertNotFound();

        $this->app['env'] = 'production';
        config(['services.telegram.sender' => 'auto']);
        $this->get(route('telegram.link'))->assertDontSee('Simulate link');
        $this->post(route('telegram.simulate'))->assertNotFound();
        $this->assertSame(0, User::whereNotNull('telegram_linked_at')->count());
    }

    public function test_set_webhook_registers_the_tunnel_address_with_the_secret_and_prints_no_secret(): void
    {
        config(['services.telegram.bot_token' => self::FAKE_TOKEN]);

        $this->artisan('telegram:set-webhook', ['address' => 'https://demo.trycloudflare.com/'])
            ->expectsOutput('Webhook registered: https://demo.trycloudflare.com/webhooks/telegram')
            ->doesntExpectOutputToContain(self::FAKE_TOKEN)
            ->doesntExpectOutputToContain(self::SECRET)
            ->assertSuccessful();

        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/setWebhook')
            && $request['url'] === 'https://demo.trycloudflare.com/webhooks/telegram'
            && $request['secret_token'] === self::SECRET);
    }

    public function test_set_webhook_refuses_a_plain_http_address_and_a_missing_token(): void
    {
        $this->artisan('telegram:set-webhook', ['address' => 'http://localhost:8000'])->assertFailed();
        $this->artisan('telegram:set-webhook', ['address' => 'https://demo.trycloudflare.com'])->assertFailed();

        Http::assertNothingSent();
    }

    private function pendingUser(): User
    {
        $user = User::factory()->pending()->create(['telegram_chat_id' => null, 'telegram_linked_at' => null]);
        $this->withSession([PendingAccount::KEY => $user->id]);

        return $user;
    }

    private function linkToken(): string
    {
        $html = $this->get(route('telegram.link'))->assertOk()->assertSee('https://t.me/SwimScheduleBot?start=', false)->getContent();
        preg_match('#\?start=([A-Za-z0-9]+)#', $html, $match);

        return $match[1];
    }
}
