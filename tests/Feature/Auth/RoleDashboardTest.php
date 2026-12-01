<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D10: one placeholder dashboard per role, in the app layout with that role's sidebar. */
class RoleDashboardTest extends TestCase
{
    use RefreshDatabase;

    /** role => [dashboard route, sidebar label, sidebar items (from config/navigation.php)] */
    private const ROLES = [
        'admin' => ['admin.dashboard', 'Admin', ['Dashboard', 'Reports', 'User management', 'Instructors', 'Class setup', 'Class sessions', 'Bookings', 'Public holidays', 'Payments', 'Payment details', 'Announcements', 'Profile']],
        'instructor' => ['instructor.dashboard', 'Instructor', ['Dashboard', 'Set availability', 'My schedule', 'Class roster', 'Request leave', 'Notifications', 'Profile']],
        'member' => ['member.dashboard', 'User', ['Dashboard', 'My swimmers', 'Book a class', 'My schedule', 'Payments', 'Progress', 'Certificates', 'Notifications', 'Profile']],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_each_role_sees_its_dashboard_title_and_its_own_sidebar(): void
    {
        foreach (self::ROLES as $role => [$route, $label, $items]) {
            $html = $this->actingAs($this->userWithRole($role))->get(route($route))->assertOk()->getContent();

            $this->assertMatchesRegularExpression('#<main.*<h1[^>]*>Dashboard</h1>#s', $html);
            preg_match('#<aside.*?</aside>#s', $html, $aside);
            $this->assertStringContainsString(">{$label}</p>", $aside[0], "The {$role} sidebar label is wrong.");
            preg_match_all('#data-nav-label>([^<]*)<#', $aside[0], $labels);
            $this->assertSame($items, $labels[1], "The {$role} sidebar items are wrong.");
            $this->assertStringContainsString('Log out', $aside[0]);
        }
    }

    public function test_the_dashboard_item_is_the_active_link(): void
    {
        foreach (self::ROLES as $role => [$route]) {
            $html = $this->actingAs($this->userWithRole($role))->get(route($route))->getContent();

            $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(route($route), '#').'"\s+aria-current="page"[^>]*>.*?data-nav-label>Dashboard<#s', $html);
            $this->assertSame(1, substr_count($html, 'aria-current="page"'));
        }
    }

    public function test_every_member_sidebar_item_is_a_real_link_once_its_page_exists(): void
    {
        $html = $this->actingAs($this->userWithRole('member'))->get(route('member.dashboard'))->getContent();

        foreach (['user/schedule', 'user/payments', 'user/progress'] as $path) {
            $this->assertStringContainsString('href="'.url($path).'"', $html);
        }
        $this->assertSame(0, substr_count($html, '(soon)'), 'Every member page is built.');
    }

    public function test_a_member_is_shown_as_user(): void
    {
        $html = $this->actingAs($this->userWithRole('member'))->get(route('member.dashboard'))->getContent();

        $this->assertStringContainsString('>User</p>', $html);
        $this->assertStringNotContainsString('Parent / Swimmer', $html);
    }

    private function userWithRole(string $role): User
    {
        $factory = User::factory()->telegramLinked();

        return match (Role::from($role)) {
            Role::Admin => User::where('role', Role::Admin)->first() ?? $factory->admin()->create(),
            Role::Instructor => tap($factory->instructor()->create(), fn (User $user) => $user->instructor()->create(['full_name' => 'Test Coach', 'status' => 'active'])),
            Role::Member => tap($factory->create(), fn (User $user) => $user->member()->create(['full_name' => 'Test Parent'])),
        };
    }
}
