<?php

namespace Tests\Feature\Telegram;

use App\Services\Messaging\DevInbox;
use App\Services\Messaging\DevInboxSender;
use App\Services\Messaging\MessageSender;
use App\Services\TelegramService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** J1: the Telegram sender behind MessageSender, and how the sender is chosen. */
class TelegramSenderTest extends TestCase
{
    private const FAKE_TOKEN = '000000:test-token-not-real';

    /** @var list<string> every log line written during the test, with its context */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram.bot_token' => self::FAKE_TOKEN, 'services.telegram.sender' => 'telegram']);
        Event::listen(MessageLogged::class, function (MessageLogged $log) {
            $this->logged[] = $log->message.' '.json_encode($log->context);
        });
    }

    public function test_a_message_goes_to_the_right_chat_with_the_right_text(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        $this->assertTrue(app(MessageSender::class)->send('555123', 'Hello from SwimSchedule'));

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'POST'
            && $request->url() === 'https://api.telegram.org/bot'.self::FAKE_TOKEN.'/sendMessage'
            && $request['chat_id'] === '555123'
            && $request['text'] === 'Hello from SwimSchedule');
        $this->assertNotLogged(self::FAKE_TOKEN);
        $this->assertNotLogged('Hello from SwimSchedule');
    }

    public function test_a_refused_message_is_a_clear_failure_and_the_token_is_not_logged(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 403, 'description' => 'Forbidden: bot was blocked by the user'], 403)]);

        $this->assertFalse(app(MessageSender::class)->send('555123', 'Your code is 123456'));

        $this->assertNotEmpty($this->logged, 'the failure is logged without secrets');
        $this->assertNotLogged(self::FAKE_TOKEN);
        $this->assertNotLogged('123456');
        $this->assertNotLogged('555123');
    }

    public function test_ok_false_with_status_200_is_a_failure(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false])]);

        $this->assertFalse(app(MessageSender::class)->send('555123', 'Hi'));
    }

    public function test_a_connection_error_does_not_throw_and_does_not_log_the_token(): void
    {
        Http::fake(fn () => throw new ConnectionException('cURL error 28 for https://api.telegram.org/bot'.self::FAKE_TOKEN.'/sendMessage'));

        $this->assertFalse(app(MessageSender::class)->send('555123', 'Hi'));
        $this->assertNotLogged(self::FAKE_TOKEN);
    }

    public function test_without_a_token_nothing_is_sent_to_telegram(): void
    {
        Http::fake();
        config(['services.telegram.bot_token' => '']);

        $this->assertFalse(app(TelegramService::class)->send('555123', 'Hi'));
        Http::assertNothingSent();
    }

    public function test_the_sender_is_chosen_by_configuration(): void
    {
        $cases = [
            // [token, sender, environment, expected]
            ['', 'telegram', 'production', DevInboxSender::class],
            ['', 'auto', 'production', DevInboxSender::class],
            [self::FAKE_TOKEN, 'auto', 'local', DevInboxSender::class],
            [self::FAKE_TOKEN, 'auto', 'production', TelegramService::class],
            [self::FAKE_TOKEN, 'telegram', 'local', TelegramService::class],
            [self::FAKE_TOKEN, 'dev', 'production', DevInboxSender::class],
        ];

        foreach ($cases as [$token, $sender, $env, $expected]) {
            $this->app['env'] = $env;
            config(['services.telegram.bot_token' => $token, 'services.telegram.sender' => $sender]);

            $this->assertInstanceOf($expected, app(MessageSender::class), 'token set: '.($token !== '' ? 'yes' : 'no').", sender {$sender}, {$env}");
        }
    }

    public function test_without_a_token_the_app_keeps_using_the_dev_inbox(): void
    {
        Http::fake();
        config(['services.telegram.bot_token' => null, 'services.telegram.sender' => 'auto']);

        $this->assertTrue(app(MessageSender::class)->send('dev-1', 'Local message'));

        Http::assertNothingSent();
        $this->assertSame('Local message', app(DevInbox::class)->messages()[0]['text']);
    }

    private function assertNotLogged(string $secret): void
    {
        foreach ($this->logged as $line) {
            $this->assertStringNotContainsString($secret, $line);
        }
    }
}
