<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    private const FORWARDED = [
        'X-Forwarded-Proto' => 'https',
        'X-Forwarded-For' => '203.0.113.9',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_proxy-probe', fn () => url('/login').' '.request()->ip());
    }

    public function test_no_proxy_is_trusted_by_default(): void
    {
        $this->assertNull(config('trustedproxy.proxies'));
    }

    public function test_forwarded_headers_are_ignored_when_no_proxy_is_trusted(): void
    {
        $this->get('http://swim.test/_proxy-probe', self::FORWARDED)
            ->assertOk()
            ->assertSee('http://swim.test/login 127.0.0.1', false);
    }

    public function test_forwarded_headers_are_used_from_a_trusted_proxy(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1']);

        $this->get('http://swim.test/_proxy-probe', self::FORWARDED)
            ->assertOk()
            ->assertSee('https://swim.test/login 203.0.113.9', false);
    }

    public function test_a_proxy_that_is_not_listed_is_not_trusted(): void
    {
        config(['trustedproxy.proxies' => '10.0.0.5, 10.0.0.6']);

        $this->get('http://swim.test/_proxy-probe', self::FORWARDED)
            ->assertOk()
            ->assertSee('http://swim.test/login 127.0.0.1', false);
    }
}
