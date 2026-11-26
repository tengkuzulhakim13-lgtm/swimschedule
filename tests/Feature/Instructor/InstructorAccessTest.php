<?php

namespace Tests\Feature\Instructor;

use App\Enums\Role;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/** Every instructor route (names starting "instructor.") answers 403 to members and the admin and sends guests to login. */
class InstructorAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_and_the_admin_get_403_on_every_instructor_route(): void
    {
        $member = User::factory()->create();
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();
        $parameters = $this->parameters();

        foreach ($this->instructorRoutes() as $route) {
            foreach ([$member, $admin] as $user) {
                $this->actingAs($user)->call($route->methods()[0], route($route->getName(), $parameters))->assertForbidden();
            }
        }
    }

    public function test_guests_are_sent_to_login_on_every_instructor_route(): void
    {
        $parameters = $this->parameters();

        foreach ($this->instructorRoutes() as $route) {
            $this->call($route->methods()[0], route($route->getName(), $parameters))->assertRedirect(route('login'));
        }
    }

    public function test_no_instructor_route_takes_an_instructor_id(): void
    {
        foreach ($this->instructorRoutes() as $route) {
            $this->assertNotContains('instructor', $route->parameterNames(), "{$route->getName()} must not take an instructor id.");
        }
    }

    /** @return list<Route> */
    private function instructorRoutes(): array
    {
        $routes = array_values(array_filter(Router::getRoutes()->getRoutes(), fn (Route $route) => str_starts_with((string) $route->getName(), 'instructor.')));
        $this->assertNotEmpty($routes);

        return $routes;
    }

    private function parameters(): array
    {
        $session = ClassSession::factory()->create();

        return [
            'session' => $session->id,
            'availability' => Availability::factory()->create()->id,
            'booking' => Booking::factory()->create(['class_session_id' => $session->id])->id,
            'leaveRequest' => LeaveRequest::factory()->create()->id,
        ];
    }
}
