<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConfigurationTest extends TestCase
{
    public function test_otp_expiry_is_sixty_seconds(): void
    {
        $this->assertSame(60, config('swimschedule.otp_expiry_seconds'));
    }

    public function test_app_time_zone_is_kuala_lumpur(): void
    {
        $this->assertSame('Asia/Kuala_Lumpur', config('app.timezone'));
        $this->assertSame('Asia/Kuala_Lumpur', date_default_timezone_get());
    }

    public function test_admin_seed_values_are_read_from_config(): void
    {
        $this->assertArrayHasKey('email', config('swimschedule.admin'));
        $this->assertArrayHasKey('password', config('swimschedule.admin'));
    }
}
