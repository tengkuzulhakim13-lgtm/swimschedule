<?php

namespace Tests\Feature\Components;

use Illuminate\View\ViewException;
use Tests\TestCase;

class ButtonComponentTest extends TestCase
{
    public function test_primary_is_the_default_variant_and_renders_a_submit_button(): void
    {
        $html = (string) $this->blade('<x-button>Save</x-button>');

        $this->assertStringContainsString('<button type="submit"', $html);
        $this->assertStringContainsString('bg-primary', $html);
        $this->assertStringContainsString('Save', $html);
    }

    public function test_each_variant_renders_its_colours(): void
    {
        $expected = [
            'primary' => 'bg-primary text-white',
            'secondary' => 'border border-primary/35 bg-card text-primary',
            'danger' => 'bg-danger text-white',
            'danger-secondary' => 'border border-danger/45 bg-card text-danger',
        ];

        foreach ($expected as $variant => $classes) {
            $html = (string) $this->blade('<x-button :variant="$variant">Go</x-button>', ['variant' => $variant]);

            $this->assertStringContainsString($classes, $html, "Variant [{$variant}] is missing its classes.");
        }
    }

    public function test_it_renders_a_link_when_given_an_href(): void
    {
        $html = (string) $this->blade('<x-button variant="secondary" href="/bookings">Open</x-button>');

        $this->assertStringContainsString('<a href="/bookings"', $html);
        $this->assertStringNotContainsString('<button', $html);
    }

    public function test_extra_attributes_and_classes_are_passed_through(): void
    {
        $html = (string) $this->blade('<x-button type="button" class="w-full" disabled>Wait</x-button>');

        $this->assertStringContainsString('type="button"', $html);
        $this->assertStringContainsString('w-full', $html);
        $this->assertStringContainsString('disabled', $html);
    }

    public function test_an_unknown_variant_is_rejected(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-button variant="rainbow">Nope</x-button>');
    }
}
