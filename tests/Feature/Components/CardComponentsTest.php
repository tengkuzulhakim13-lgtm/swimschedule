<?php

namespace Tests\Feature\Components;

use Illuminate\View\ViewException;
use Tests\TestCase;

class CardComponentsTest extends TestCase
{
    public function test_card_shows_its_title_actions_and_content(): void
    {
        $html = (string) $this->blade(
            '<x-card title="Today\'s classes"><x-slot:actions><a href="/all">View all</a></x-slot> Body text</x-card>'
        );

        $this->assertStringContainsString('rounded-card border border-border bg-card', $html);
        $this->assertStringContainsString('Today&#039;s classes', $html);
        $this->assertMatchesRegularExpression('#<header.*View all.*</header>#s', $html, 'The action must sit in the card header.');
        $this->assertStringNotContainsString('x-slot', $html);
        $this->assertStringContainsString('Body text', $html);
    }

    public function test_stat_card_shows_label_value_and_caption(): void
    {
        $html = (string) $this->blade('<x-stat-card label="Classes today" value="8" caption="5 confirmed" />');

        $this->assertStringContainsString('Classes today', $html);
        $this->assertMatchesRegularExpression('/text-3xl[^>]*>8</', $html);
        $this->assertStringContainsString('5 confirmed', $html);
    }

    public function test_each_banner_type_has_its_colours(): void
    {
        $expected = [
            'info' => ['bg-primary-soft text-primary', 'status'],
            'warning' => ['bg-warning-soft text-warning', 'status'],
            'error' => ['bg-danger-soft text-danger', 'alert'],
        ];

        foreach ($expected as $type => [$classes, $role]) {
            $html = (string) $this->blade('<x-banner :type="$type">Message</x-banner>', ['type' => $type]);

            $this->assertStringContainsString($classes, $html, "Banner [{$type}] is missing its colours.");
            $this->assertStringContainsString("role=\"{$role}\"", $html);
        }
    }

    public function test_an_unknown_banner_type_is_rejected(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-banner type="party">Nope</x-banner>');
    }
}
