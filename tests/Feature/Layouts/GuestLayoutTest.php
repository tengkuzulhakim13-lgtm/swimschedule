<?php

namespace Tests\Feature\Layouts;

use Tests\TestCase;

class GuestLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_layout_has_brand_panel_card_heading_and_footer(): void
    {
        $html = (string) $this->blade(
            '<x-layouts::guest title="Log in" heading="Welcome back" subheading="Log in to continue">'
            .'<form>Fields</form><x-slot:footer>New here? Sign up</x-slot> </x-layouts::guest>'
        );

        $this->assertStringContainsString('<title>Log in · '.config('app.name').'</title>', $html);
        $this->assertMatchesRegularExpression('#<aside[^>]*bg-primary.*'.config('app.name').'.*</aside>#s', $html);
        $this->assertMatchesRegularExpression('#<main.*<h1[^>]*>Welcome back</h1>.*Log in to continue.*<form>Fields</form>.*New here\? Sign up.*</main>#s', $html);
        $this->assertStringContainsString('rounded-card border border-border bg-card', $html);
    }

    public function test_title_falls_back_to_the_heading(): void
    {
        $html = (string) $this->blade('<x-layouts::guest heading="Verify OTP">Code</x-layouts::guest>');

        $this->assertStringContainsString('<title>Verify OTP · ', $html);
    }

    public function test_guest_layout_preview_is_local_only(): void
    {
        $this->app['env'] = 'local';
        $this->get(route('styleguide.guest'))->assertOk()->assertSee('Welcome back');

        $this->app['env'] = 'production';
        $this->get(route('styleguide.guest'))->assertNotFound();
    }
}
