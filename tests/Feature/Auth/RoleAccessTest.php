<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D9: each role lands on its own dashboard and cannot open the other roles' pages. */
class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    /** role => its dashboard route and URL */
    private const DASHBOARDS = [
        'admin' => ['admin.dashboard', '/admin'],
        'instructor' => ['instructor.dashboard', '/instructor'],
        'member' => ['member.dashboard', '/user'],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_each_role_is_sent_to_its_own_dashboard(): void
    {
        foreach (self::DASHBOARDS as $role => [$route]) {
            $user = $this->userWithRole($role);

            $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route($route));
            $this->actingAs($user)->get(route($route))->assertOk();
        }
    }

    public function test_after_the_code_each_role_lands_on_its_own_dashboard(): void
    {
        foreach (self::DASHBOARDS as $role => [$route]) {
            $user = $this->userWithRole($role);

            $this->post(route('login.store'), ['login' => $user->username, 'password' => 'password'])->assertRedirect(route('otp.show'));
            preg_match('/\b(\d{6})\b/', app(DevInbox::class)->messages()[0]['text'], $code);

            $this->followingRedirects()
                ->post(route('otp.verify'), ['code' => str_split($code[1])])
                ->assertOk();
            $this->assertAuthenticatedAs($user);
            $this->get(route('dashboard'))->assertRedirect(route($route));

            $this->post(route('logout'));
        }
    }

    public function test_no_role_can_open_another_roles_pages(): void
    {
        foreach (self::DASHBOARDS as $role => $unused) {
            $user = $this->userWithRole($role);

            foreach (self::DASHBOARDS as $otherRole => [, $url]) {
                $response = $this->actingAs($user)->get($url);

                $otherRole === $role ? $response->assertOk() : $response->assertForbidden();
            }
        }
    }

    public function test_a_member_gets_forbidden_on_admin_urls_and_an_instructor_on_member_pages(): void
    {
        $this->actingAs($this->userWithRole('member'))->get('/admin')->assertForbidden();
        $this->actingAs($this->userWithRole('instructor'))->get('/user')->assertForbidden();
    }

    public function test_anonymous_visitors_are_sent_to_login(): void
    {
        foreach (self::DASHBOARDS as [, $url]) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_pending_and_inactive_accounts_only_see_their_status_page(): void
    {
        // The admin is always active (one-admin rule), so only instructors and members are checked.
        foreach (['pending' => 'account.pending', 'inactive' => 'account.inactive'] as $status => $page) {
            foreach (['instructor', 'member'] as $role) {
                $user = $this->userWithRole($role);
                $user->forceFill(['status' => $status])->save();

                foreach (self::DASHBOARDS as [, $anyUrl]) {
                    $this->actingAs($user)->get($anyUrl)->assertRedirect(route($page));
                }
            }
        }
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
