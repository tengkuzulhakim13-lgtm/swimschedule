<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_urls_are_https_behind_a_tls_terminating_proxy(): void
    {
        Route::get('/_proxy-probe', fn () => url('/login'));

        $this->get('http://swim.test/_proxy-probe', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSee('https://swim.test/login', false);
    }

    public function test_urls_stay_http_without_the_forwarded_header(): void
    {
        Route::get('/_proxy-probe', fn () => url('/login'));

        $this->get('http://swim.test/_proxy-probe')
            ->assertOk()
            ->assertSee('http://swim.test/login', false);
    }
}
