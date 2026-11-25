<?php

namespace Tests\Feature\Layouts;

use Tests\TestCase;

class AppLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_app_layout_has_sidebar_header_actions_and_content(): void
    {
        $html = (string) $this->blade(
            '<x-layouts::app title="Dashboard" subtitle="Overview" role-label="Admin">'
            .'<x-slot:nav><x-sidebar.item href="/a" active>Home</x-sidebar.item><x-sidebar.item href="/b">Other</x-sidebar.item></x-slot> '
            .'<x-slot:actions><button>New class</button></x-slot> '
            .'<p>Page body</p></x-layouts::app>'
        );

        $this->assertStringContainsString('<title>Dashboard · '.config('app.name').'</title>', $html);
        $this->assertMatchesRegularExpression('#<aside.*'.config('app.name').'.*Admin.*<nav aria-label="Main".*Home.*Other.*</nav>.*</aside>#s', $html);
        $this->assertMatchesRegularExpression('#<main.*<header.*<h1[^>]*>Dashboard</h1>.*Overview.*New class.*</header>.*Page body.*</main>#s', $html);
        $this->assertStringNotContainsString('x-slot', $html);
    }

    public function test_only_the_active_sidebar_item_is_highlighted(): void
    {
        $active = (string) $this->blade('<x-sidebar.item href="/a" :active="true">Home</x-sidebar.item>');
        $idle = (string) $this->blade('<x-sidebar.item href="/b">Other</x-sidebar.item>');

        $this->assertStringContainsString('aria-current="page"', $active);
        $this->assertStringContainsString('bg-primary-soft', $active);
        $this->assertStringNotContainsString('aria-current', $idle);
        $this->assertStringNotContainsString('bg-primary-soft', $idle);
    }

    public function test_header_without_subtitle_or_actions_renders_only_the_title(): void
    {
        $html = (string) $this->blade('<x-page-header title="Bookings" />');

        $this->assertStringContainsString('>Bookings</h1>', $html);
        $this->assertStringNotContainsString('<p', $html);
    }

    public function test_app_layout_preview_is_local_only(): void
    {
        $this->app['env'] = 'local';
        $this->get(route('styleguide.app'))->assertOk()->assertSee('Today&#039;s classes', false);

        $this->app['env'] = 'production';
        $this->get(route('styleguide.app'))->assertNotFound();
    }
}
