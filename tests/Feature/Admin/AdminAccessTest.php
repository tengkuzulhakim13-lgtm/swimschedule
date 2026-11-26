<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Pool;
use App\Models\RescheduleRequest;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/** Every admin route (all names starting "admin.") answers 403 to instructors and members and sends guests to login. */
class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admins_get_403_on_every_admin_route(): void
    {
        $member = User::factory()->telegramLinked()->create();
        $instructorUser = User::factory()->telegramLinked()->instructor()->create();
        $parameters = $this->parameters();

        foreach ($this->adminRoutes() as $route) {
            foreach ([$member, $instructorUser] as $user) {
                $this->actingAs($user)
                    ->call($route->methods()[0], route($route->getName(), $parameters))
                    ->assertForbidden();
            }
        }
    }

    public function test_guests_are_sent_to_login_on_every_admin_route(): void
    {
        $parameters = $this->parameters();

        foreach ($this->adminRoutes() as $route) {
            $this->call($route->methods()[0], route($route->getName(), $parameters))->assertRedirect(route('login'));
        }
    }

    /** @return list<Route> */
    private function adminRoutes(): array
    {
        $routes = array_values(array_filter(
            Router::getRoutes()->getRoutes(),
            fn (Route $route) => str_starts_with((string) $route->getName(), 'admin.'),
        ));
        $this->assertNotEmpty($routes);

        return $routes;
    }

    /** Real ids for every route parameter, so the role check (not a missing record) answers. */
    private function parameters(): array
    {
        $target = User::factory()->pending()->create();
        $instructor = User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Coach', 'status' => 'active']);
        $certification = $instructor->certifications()->create(['name' => 'Lifeguard', 'issued_date' => '2026-01-01', 'expiry_date' => '2027-01-01']);
        User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();

        return [
            'user' => $target->id,
            'instructor' => $instructor->id,
            'certification' => $certification->id,
            'skillLevel' => SkillLevel::factory()->create()->id,
            'pool' => Pool::factory()->create()->id,
            'package' => Package::factory()->create()->id,
            'session' => ClassSession::factory()->create()->id,
            'booking' => Booking::factory()->create()->id,
            'rescheduleRequest' => RescheduleRequest::factory()->create()->id,
            'payment' => Payment::factory()->create()->id,
            'announcement' => Announcement::factory()->create()->id,
        ];
    }
}
