<?php

namespace Tests\Feature\Quality;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * I5: the markup that keeps pages inside a phone screen. The look itself was checked with screenshots at
 * 390 px (see progress.md); these tests keep the pieces from being removed by accident.
 */
class ResponsiveLayoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_sidebar_collapses_into_a_menu_button_below_the_desktop_width(): void
    {
        $this->withoutVite();
        $html = $this->actingAs(Member::factory()->create()->user)->get(route('member.dashboard'))->getContent();

        $this->assertMatchesRegularExpression('#<button[^>]*type="button"[^>]*lg:hidden[^>]*aria-controls="sidebar-menu"[^>]*aria-expanded="false"#s', $html);
        $this->assertMatchesRegularExpression('#<div id="sidebar-menu" class="hidden [^"]*lg:flex#', $html);
        $this->assertMatchesRegularExpression('#id="sidebar-menu".*<nav aria-label="Main"#s', $html);
    }

    public function test_tables_scroll_inside_their_own_box(): void
    {
        $html = (string) $this->blade('<x-table :headers="[\'A\']"><tr><td>1</td></tr></x-table>');

        // "relative" keeps visually hidden (absolutely positioned) inputs inside the scroll box too.
        $this->assertMatchesRegularExpression('#<div class="relative overflow-x-auto" data-table-scroll#', $html);
    }
}
