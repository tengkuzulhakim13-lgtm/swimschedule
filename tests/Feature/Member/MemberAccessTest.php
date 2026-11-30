<?php

namespace Tests\Feature\Member;

use App\Enums\Role;
use App\Models\Booking;
use App\Models\Enrolment;
use App\Models\Payment;
use App\Models\Swimmer;
use App\Models\SwimmerCertificate;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/** Every member route (names starting "member.") answers 403 to instructors and the admin and sends guests to login. */
class MemberAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_instructors_and_the_admin_get_403_on_every_member_route(): void
    {
        $instructor = tap(User::factory()->instructor()->create(), fn (User $user) => $user->instructor()->create(['full_name' => 'Test Coach', 'status' => 'active']));
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();
        $parameters = $this->parameters();

        foreach ($this->memberRoutes() as $route) {
            foreach ([$instructor, $admin] as $user) {
                $this->actingAs($user)->call($route->methods()[0], route($route->getName(), $parameters))->assertForbidden();
            }
        }
    }

    public function test_guests_are_sent_to_login_on_every_member_route(): void
    {
        $parameters = $this->parameters();

        foreach ($this->memberRoutes() as $route) {
            $this->call($route->methods()[0], route($route->getName(), $parameters))->assertRedirect(route('login'));
        }
    }

    public function test_no_member_route_takes_a_member_or_user_id(): void
    {
        foreach ($this->memberRoutes() as $route) {
            $this->assertEmpty(array_intersect(['member', 'user'], $route->parameterNames()), "{$route->getName()} must not take a member id.");
        }
    }

    /** @return list<Route> */
    private function memberRoutes(): array
    {
        $routes = array_values(array_filter(Router::getRoutes()->getRoutes(), fn (Route $route) => str_starts_with((string) $route->getName(), 'member.')));
        $this->assertNotEmpty($routes);

        return $routes;
    }

    private function parameters(): array
    {
        return ['swimmer' => Swimmer::factory()->create()->id, 'payment' => Payment::factory()->create()->id, 'booking' => Booking::factory()->create()->id, 'enrolment' => Enrolment::factory()->create()->id, 'certificate' => SwimmerCertificate::factory()->create()->id, 'waitlistEntry' => WaitlistEntry::factory()->create()->id];
    }
}
