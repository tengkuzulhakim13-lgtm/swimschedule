<?php

namespace Tests\Feature\Layouts;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\ViewException;
use Tests\TestCase;

class RoleSidebarTest extends TestCase
{
    /** These tests are about highlighting and the link lists, so every sidebar page is given a stand-in route. */
    protected function setUp(): void
    {
        parent::setUp();

        foreach (config('navigation') as $menu) {
            foreach ($menu['items'] as $item) {
                Route::get($item['path'], fn () => '');
            }
        }
    }

    /** The B12 lists from implementation-plan.md, in order. */
    private const EXPECTED = [
        'admin' => ['Dashboard', 'Reports', 'User management', 'Instructors', 'Class setup', 'Class sessions', 'Bookings', 'Public holidays', 'Payments', 'Payment details', 'Announcements'],
        'instructor' => ['Dashboard', 'Set availability', 'My schedule', 'Class roster', 'Request leave', 'Notifications'],
        'member' => ['Dashboard', 'My swimmers', 'Book a class', 'My schedule', 'Payments', 'Progress', 'Certificates', 'Notifications'],
    ];

    public function test_each_role_shows_exactly_its_links_and_no_others(): void
    {
        $this->assertSame(array_keys(self::EXPECTED), array_keys(config('navigation')), 'Only the three roles have menus.');

        foreach (self::EXPECTED as $role => $labels) {
            $this->assertSame($labels, $this->linkLabels($role), "Sidebar links for [{$role}] are wrong.");
        }
    }

    public function test_profile_and_log_out_sit_in_the_account_block_with_admin_links_grouped(): void
    {
        foreach (array_keys(self::EXPECTED) as $role) {
            preg_match('#<nav aria-label="Account".*?</nav>#s', $this->render($role), $account);
            $this->assertStringContainsString('data-nav-label>Profile<', $account[0], "[{$role}] Profile is in the account block.");
            $this->assertStringContainsString('Log out', $account[0]);
        }

        preg_match_all('#data-nav-group>([^<]*)<#', $this->render('admin'), $groups);
        $this->assertSame(['Overview', 'People', 'Classes', 'Money', 'Club'], $groups[1]);
    }

    public function test_links_point_to_the_role_pages(): void
    {
        $html = $this->render('member');

        $this->assertStringContainsString('href="'.url('user/swimmers').'"', $html);
        $this->assertStringContainsString('href="'.url('user/book/package').'"', $html);
        $this->assertStringContainsString('href="'.url('notifications').'"', $html);
        $this->assertStringContainsString('User', $html);
    }

    public function test_the_current_page_is_highlighted(): void
    {
        $this->assertSame(['User management'], $this->activeLabels('admin', 'admin/users'));
        $this->assertSame(['User management'], $this->activeLabels('admin', 'admin/users/5/edit'));
        $this->assertSame(['Dashboard'], $this->activeLabels('admin', 'admin'));
        $this->assertSame(['Book a class'], $this->activeLabels('member', 'user/book/sessions'));
        $this->assertSame(['Request leave'], $this->activeLabels('instructor', 'instructor/leave'));
        $this->assertSame([], $this->activeLabels('instructor', 'somewhere/else'));
    }

    public function test_the_request_path_is_used_by_default(): void
    {
        $this->app->instance('request', Request::create('/instructor/schedule'));

        $this->assertSame(['My schedule'], $this->activeLabels('instructor'));
    }

    public function test_an_unknown_role_is_rejected(): void
    {
        $this->expectException(ViewException::class);

        $this->render('superuser');
    }

    private function render(string $role, ?string $current = null): string
    {
        return (string) $this->blade('<x-role-sidebar :role="$role" :current="$current" />', compact('role', 'current'));
    }

    /** @return list<string> */
    private function linkLabels(string $role): array
    {
        preg_match('#<nav aria-label="Main".*?</nav>#s', $this->render($role), $nav);
        preg_match_all('#data-nav-label>([^<]*)<#', $nav[0], $links);

        return $links[1];
    }

    /** @return list<string> */
    private function activeLabels(string $role, ?string $current = null): array
    {
        preg_match_all('#aria-current="page"[^>]*>.*?data-nav-label>([^<]*)<#s', $this->render($role, $current), $links);

        return $links[1];
    }
}
