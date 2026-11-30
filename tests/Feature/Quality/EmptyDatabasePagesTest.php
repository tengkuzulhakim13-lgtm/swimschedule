<?php

namespace Tests\Feature\Quality;

use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\Package;
use App\Models\Swimmer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/**
 * I3: on an empty database (only the three signed-in accounts and their profiles), every GET page of each
 * role opens without an error. Pages are found from the route list, so a new page is checked automatically.
 */
class EmptyDatabasePagesTest extends TestCase
{
    use RefreshDatabase;

    /** Pages that are not HTML pages (files) and need a record to exist. */
    private const NOT_PAGES = ['payment-qr'];

    /** Pages that hold only a form, no list, so they have no empty state. */
    private const FORM_PAGES = [
        'admin.skill-levels.create', 'admin.pools.create', 'admin.packages.create', 'admin.payment-settings.edit', 'profile.show',
    ];

    /** Extra query strings: tabs and views of pages that show different lists. */
    private const VARIANTS = [
        'admin.bookings.index' => [['tab' => 'reschedule'], ['tab' => 'waitlist']],
        'admin.users.index' => [['role' => 'instructor'], ['role' => 'member'], ['search' => 'nobody']],
        'admin.payments.index' => [['status' => 'pending_verification'], ['search' => 'nobody']],
        'instructor.schedule' => [['view' => 'week'], ['view' => 'month'], ['view' => 'list']],
        'member.schedule' => [['tab' => 'upcoming'], ['tab' => 'past'], ['tab' => 'cancelled']],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
    }

    public function test_every_admin_page_opens_on_an_empty_database(): void
    {
        $this->assertPagesOpen(Admin::factory()->create()->user, 'admin.');
    }

    public function test_every_instructor_page_opens_on_an_empty_database(): void
    {
        $this->assertPagesOpen(Instructor::factory()->create()->user, 'instructor.');
    }

    public function test_every_member_page_opens_on_an_empty_database(): void
    {
        $this->assertPagesOpen(Member::factory()->create()->user, 'member.');
    }

    public function test_empty_lists_offer_the_next_step_where_the_role_has_one(): void
    {
        $admin = Admin::factory()->create()->user;
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee('Create a session');
        $this->actingAs($admin)->get(route('admin.instructors.index'))->assertSee('Go to User management');
        $this->actingAs($admin)->get(route('admin.users.index'))->assertSee('No users yet.')->assertDontSee('Show all users');
        $this->actingAs($admin)->get(route('admin.users.index', ['search' => 'nobody']))->assertSee('No users match this search.')->assertSee('Show all users');
        $this->actingAs($admin)->get(route('admin.payments.index'))->assertSee('No payments yet.');
        $this->actingAs($admin)->get(route('admin.class-setup'))->assertSee('No skill levels yet.')->assertSee('No pools yet.')->assertSee('No packages yet.');

        $instructor = Instructor::factory()->create()->user;
        $this->actingAs($instructor)->get(route('instructor.roster'))->assertSee('Set availability');
        $this->actingAs($instructor)->get(route('instructor.schedule', ['view' => 'month']))->assertSee('No classes this month.');

        $member = Member::factory()->create()->user;
        $book = route('member.book.package');
        foreach (['member.dashboard', 'member.payments', 'member.schedule'] as $page) {
            $this->actingAs($member)->get(route($page))->assertSee('Book a class')->assertSee('href="'.$book.'"', false);
        }
        $this->actingAs($member)->get(route('member.certificates.index'))->assertSee('View progress');
        $this->actingAs($member)->get(route('member.swimmers.index'))->assertSee('href="#swimmer-form"', false);
        $this->actingAs($member)->get($book)->assertSee('The club has no packages to book yet.');
    }

    public function test_pages_with_one_record_and_nothing_under_it_still_open(): void
    {
        $admin = Admin::factory()->create();
        $instructor = Instructor::factory()->create();
        $member = Member::factory()->create();
        $swimmer = Swimmer::factory()->for($member)->create();
        $package = Package::factory()->create();
        $session = ClassSession::factory()->for($instructor)->create(['session_date' => '2026-12-01']);

        $this->actingAs($admin->user)->get(route('admin.instructors.index', ['instructor' => $instructor->id]))->assertOk();
        $this->actingAs($admin->user)->get(route('admin.sessions.edit', $session))->assertOk();
        $this->actingAs($instructor->user)->get(route('instructor.roster', ['session' => $session->id]))->assertOk()->assertSee('Nobody is booked on this class.');
        $this->actingAs($member->user)->get(route('member.progress', ['swimmer' => $swimmer->id]))->assertOk()->assertSee('No attendance marked yet.');
        $this->actingAs($member->user)->get(route('member.swimmers.edit', $swimmer))->assertOk();

        $this->actingAs($member->user)->post(route('member.book.package.store'), ['swimmer_id' => $swimmer->id, 'package_id' => $package->id]);
        $this->actingAs($member->user)->get(route('member.book.sessions'))->assertOk()->assertSee('data-empty-state', false);
    }

    private function assertPagesOpen(User $user, string $prefix): void
    {
        $visited = 0;

        foreach ($this->pagesFor($prefix) as $name) {
            foreach ([[], ...self::VARIANTS[$name] ?? []] as $query) {
                $url = route($name, $query);
                $response = $this->actingAs($user)->followingRedirects()->get($url);

                $this->assertSame(200, $response->status(), "{$url} answered {$response->status()} on an empty database.");
                $this->assertStringNotContainsString('data-error-page', $response->getContent(), "{$url} ended on an error page.");

                if (! in_array($name, self::FORM_PAGES, true)) {
                    $this->assertStringContainsString('data-empty-state', $response->getContent(), "{$url} shows no empty-state message.");
                }
                $visited++;
            }
        }

        $this->assertGreaterThan(5, $visited);
    }

    /** @return list<string> GET route names of the role, plus the shared pages, that need no record. */
    private function pagesFor(string $prefix): array
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => in_array('GET', $route->methods(), true) && $route->getName() !== null)
            ->filter(fn (Route $route) => str_starts_with($route->getName(), $prefix) || in_array($route->getName(), ['dashboard', 'profile.show', 'notifications.index'], true))
            ->reject(fn (Route $route) => in_array($route->getName(), self::NOT_PAGES, true) || $route->parameterNames() !== [])
            ->map(fn (Route $route) => $route->getName())
            ->values()
            ->all();
    }
}
