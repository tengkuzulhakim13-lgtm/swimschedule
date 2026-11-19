<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageSmokeTest extends TestCase
{
    public function test_home_page_returns_ok(): void
    {
        $this->get('/')->assertOk();
    }
}
