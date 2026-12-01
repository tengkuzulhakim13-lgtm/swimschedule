<?php

namespace Tests\Feature\Telegram;

use Illuminate\Http\Client\Request;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** telegram:webhook-info shows the bot, token validity and webhook state; never the token. */
class TelegramWebhookInfoTest extends TestCase
{
    private const TOKEN = '000000:test-token-not-real';

    /** @var list<string> */
    private array $logged = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram.bot_token' => self::TOKEN, 'app.timezone' => 'Asia/Kuala_Lumpur']);
        Event::listen(MessageLogged::class, fn (MessageLogged $log) => $this->logged[] = $log->message.' '.json_encode($log->context));
    }

    public function test_it_prints_the_bot_and_the_webhook_state(): void
    {
        Http::fake([
            'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['id' => 1, 'is_bot' => true, 'username' => 'SwimScheduleBot']]),
            'api.telegram.org/*/getWebhookInfo' => Http::response(['ok' => true, 'result' => [
                'url' => 'https://demo.trycloudflare.com/webhooks/telegram',
                'has_custom_certificate' => false,
                'pending_update_count' => 3,
                'last_error_date' => 1764576000, // 2025-12-01 08:00:00 UTC
                'last_error_message' => 'Wrong response from the webhook: 403 Forbidden',
                'ip_address' => '203.0.113.9',
            ]]),
        ]);

        $output = $this->runInfo('telegram:webhook-info', 0);

        foreach (['@SwimScheduleBot', 'Token valid', 'yes', 'https://demo.trycloudflare.com/webhooks/telegram', 'pending_update_count', '3',
            'last_error_date', '2025-12-01 16:00:00', 'Wrong response from the webhook: 403 Forbidden'] as $expected) {
            $this->assertStringContainsString($expected, $output);
        }
        $this->assertStringNotContainsString('203.0.113.9', $output, 'only the listed fields are printed');
        $this->assertStringNotContainsString(self::TOKEN, $output);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/getMe'));
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/getWebhookInfo'));
    }

    public function test_no_webhook_and_no_errors_are_shown_plainly(): void
    {
        Http::fake([
            'api.telegram.org/*/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'SwimScheduleBot']]),
            'api.telegram.org/*/getWebhookInfo' => Http::response(['ok' => true, 'result' => ['url' => '', 'pending_update_count' => 0]]),
        ]);

        $output = $this->runInfo('telegram:webhook-info', 0);

        $this->assertStringContainsString('none registered', $output);
        $this->assertMatchesRegularExpression('/last_error_date\s*\|\s*-/', $output);
    }

    public function test_a_rejected_token_is_reported_as_invalid_without_printing_or_logging_it(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 401, 'description' => 'Unauthorized'], 401)]);

        $output = $this->runInfo('telegram:webhook-info', 1);

        $this->assertMatchesRegularExpression('/Token valid\s*\|\s*no/', $output);
        $this->assertStringContainsString('Telegram did not accept the token', $output);
        $this->assertStringNotContainsString(self::TOKEN, $output);
        Http::assertSentCount(1); // getWebhookInfo is not asked once getMe failed
        foreach ($this->logged as $line) {
            $this->assertStringNotContainsString(self::TOKEN, $line);
        }
    }

    public function test_without_a_token_nothing_is_called(): void
    {
        Http::fake();
        config(['services.telegram.bot_token' => '']);

        $output = $this->runInfo('telegram:webhook-info', 1);

        $this->assertStringContainsString('TELEGRAM_BOT_TOKEN is not set', $output);
        Http::assertNothingSent();
    }

    private function runInfo(string $command, int $exitCode): string
    {
        $this->assertSame($exitCode, Artisan::call($command));

        return Artisan::output();
    }
}
