<?php

namespace Tests\Feature\Telegram;

use App\Models\TelegramLinkToken;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** J2: POST /webhooks/telegram verifies the secret header first, then links "/start <token>" once. */
class TelegramWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-webhook-secret';

    private const TOKEN = 'abcDEF1234567890abcDEF1234567890abcDEF12';

    private int $updateId = 1000;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram.webhook_secret' => self::SECRET]);
        Http::fake(); // the replies go to the dev inbox; nothing may reach Telegram
    }

    public function test_a_valid_token_links_the_chat_and_confirms_it_in_telegram(): void
    {
        $user = $this->userWithToken();

        $this->start(self::TOKEN, 777001)->assertOk()->assertJson(['ok' => true]);

        $user->refresh();
        $this->assertSame('777001', $user->telegram_chat_id);
        $this->assertNotNull($user->telegram_linked_at);
        $this->assertNotNull($user->telegramLinkTokens()->sole()->used_at);
        $this->assertSame([['777001', 'Telegram is now linked']], $this->replies('Telegram is now linked'));
        Http::assertNothingSent();
    }

    public function test_expired_used_and_unknown_tokens_do_not_link(): void
    {
        $expired = $this->userWithToken('expiredToken000000000000000000000000000', ['expires_at' => now()->subMinute()]);
        $used = $this->userWithToken('usedToken00000000000000000000000000000000', ['used_at' => now()->subMinute()]);

        $this->start('expiredToken000000000000000000000000000', 777002)->assertOk();
        $this->start('usedToken00000000000000000000000000000000', 777003)->assertOk();
        $this->start('neverIssuedToken', 777004)->assertOk();

        foreach ([$expired, $used] as $user) {
            $user->refresh();
            $this->assertNull($user->telegram_chat_id);
            $this->assertNull($user->telegram_linked_at);
        }
        $this->assertNull($expired->telegramLinkTokens()->sole()->used_at);
        $this->assertCount(3, $this->replies('not valid or has expired'));
    }

    public function test_a_chat_already_linked_to_another_account_is_refused(): void
    {
        $other = User::factory()->telegramLinked()->create(['telegram_chat_id' => '777005']);
        $user = $this->userWithToken();

        $this->start(self::TOKEN, 777005)->assertOk();

        $this->assertNull($user->fresh()->telegram_linked_at);
        $this->assertNull($user->telegramLinkTokens()->sole()->used_at);
        $this->assertSame('777005', $other->fresh()->telegram_chat_id);
        $this->assertCount(1, $this->replies('already linked to another SwimSchedule account'));
    }

    public function test_a_wrong_or_missing_secret_is_refused_and_changes_nothing(): void
    {
        $user = $this->userWithToken();
        $payload = $this->update('/start '.self::TOKEN, 777006);

        $this->postJson(route('webhooks.telegram'), $payload)->assertForbidden();
        $this->postJson(route('webhooks.telegram'), $payload, ['X-Telegram-Bot-Api-Secret-Token' => 'wrong'])->assertForbidden();
        $this->postJson(route('webhooks.telegram'), $payload, ['X-Telegram-Bot-Api-Secret-Token' => ''])->assertForbidden();

        $this->assertNull($user->fresh()->telegram_linked_at);
        $this->assertNull($user->telegramLinkTokens()->sole()->used_at);
        $this->assertSame([], app(DevInbox::class)->messages());
        Http::assertNothingSent();
    }

    public function test_without_a_configured_secret_every_request_is_refused(): void
    {
        $user = $this->userWithToken();
        config(['services.telegram.webhook_secret' => '']);

        $this->postJson(route('webhooks.telegram'), $this->update('/start '.self::TOKEN, 777007), ['X-Telegram-Bot-Api-Secret-Token' => ''])->assertForbidden();

        $this->assertNull($user->fresh()->telegram_linked_at);
    }

    public function test_a_repeated_update_does_nothing(): void
    {
        $user = $this->userWithToken();
        $payload = $this->update('/start '.self::TOKEN, 777008);

        $this->send($payload)->assertOk();
        $linkedAt = $user->fresh()->telegram_linked_at;
        $this->travel(5)->seconds();
        $this->send($payload)->assertOk();

        $this->assertEquals($linkedAt, $user->fresh()->telegram_linked_at);
        $this->assertCount(1, app(DevInbox::class)->messages());
    }

    public function test_no_csrf_token_is_needed(): void
    {
        $this->app['env'] = 'production'; // Laravel skips the CSRF check only while testing
        $user = $this->userWithToken();

        $this->start(self::TOKEN, 777009)->assertOk();

        $this->assertNotNull($user->fresh()->telegram_linked_at);
    }

    public function test_other_messages_and_group_chats_change_nothing(): void
    {
        $user = $this->userWithToken();

        $this->send($this->update('hello', 777010))->assertOk();
        $this->send($this->update('/start '.self::TOKEN, -777010, 'group'))->assertOk();
        $this->send(['update_id' => ++$this->updateId, 'edited_message' => []])->assertOk();

        $this->assertNull($user->fresh()->telegram_linked_at);
        $this->assertSame([], app(DevInbox::class)->messages());
    }

    public function test_start_without_a_token_explains_how_to_link(): void
    {
        $this->send($this->update('/start', 777011))->assertOk();

        $this->assertCount(1, $this->replies('open the Link Telegram page'));
    }

    public function test_the_webhook_is_rate_limited(): void
    {
        for ($i = 0; $i < 120; $i++) {
            $this->send($this->update('hello', 777012))->assertOk();
        }

        $this->send($this->update('hello', 777012))->assertTooManyRequests();
    }

    private function userWithToken(string $token = self::TOKEN, array $attributes = []): User
    {
        $user = User::factory()->pending()->create(['telegram_chat_id' => null, 'telegram_linked_at' => null]);
        $user->telegramLinkTokens()->create(['token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(15)]);
        if ($attributes !== []) {
            TelegramLinkToken::where('user_id', $user->id)->update($attributes);
        }

        return $user;
    }

    private function start(string $token, int $chatId): TestResponse
    {
        return $this->send($this->update('/start '.$token, $chatId));
    }

    private function send(array $payload): TestResponse
    {
        return $this->postJson(route('webhooks.telegram'), $payload, ['X-Telegram-Bot-Api-Secret-Token' => self::SECRET]);
    }

    private function update(string $text, int $chatId, string $type = 'private'): array
    {
        return [
            'update_id' => ++$this->updateId,
            'message' => ['message_id' => 1, 'text' => $text, 'chat' => ['id' => $chatId, 'type' => $type], 'date' => now()->timestamp],
        ];
    }

    /** @return list<array{string, string}> [chat, needle] for each dev-inbox reply containing $needle */
    private function replies(string $needle): array
    {
        return collect(app(DevInbox::class)->messages())
            ->filter(fn (array $m) => str_contains($m['text'], $needle))
            ->map(fn (array $m) => [$m['chat_id'], $needle])->values()->all();
    }
}
