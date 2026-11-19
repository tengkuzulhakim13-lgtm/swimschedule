<?php

namespace Tests\Feature\Components;

use Tests\TestCase;

class FilterComponentsTest extends TestCase
{
    public function test_active_and_inactive_chips_look_different(): void
    {
        $active = (string) $this->blade('<x-chip href="/users" active>All roles</x-chip>');
        $inactive = (string) $this->blade('<x-chip href="/users?role=instructor">Instructor</x-chip>');

        $this->assertStringContainsString('aria-current="true"', $active);
        $this->assertStringContainsString('border-primary bg-primary-soft', $active);
        $this->assertStringNotContainsString('aria-current', $inactive);
        $this->assertStringContainsString('border-border bg-card', $inactive);
    }

    public function test_a_chip_without_href_is_a_toggle_button(): void
    {
        $html = (string) $this->blade('<x-chip>Status: All</x-chip>');

        $this->assertStringContainsString('<button type="button" aria-pressed="false"', $html);
    }

    public function test_search_input_has_a_label(): void
    {
        $html = (string) $this->blade('<x-search-input label="Search users" value="aisha" />');

        $this->assertStringContainsString('<label for="search" class="sr-only">Search users</label>', $html);
        $this->assertMatchesRegularExpression('/<input\s+id="search"\s+name="search"\s+type="search"\s+value="aisha"/', $html);
    }

    public function test_filter_bar_is_a_get_form_that_keeps_chosen_filters(): void
    {
        $this->get('/?role=instructor&page=2');

        $html = (string) $this->blade(
            '<x-filter-bar action="/admin/users" :keep="[\'role\']"><x-search-input /></x-filter-bar>'
        );

        $this->assertStringContainsString('<form method="GET" action="/admin/users"', $html);
        $this->assertStringContainsString('<input type="hidden" name="role" value="instructor">', $html);
        $this->assertStringNotContainsString('name="page"', $html);
    }
}
