<?php

namespace Tests\Feature\Quality;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\SingleAdminViolation;
use App\Models\Admin;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

/** I8: there is exactly one admin, created by the seeder, and nothing in the app can add, change or remove it. */
class OneAdminTest extends TestCase
{
    use RefreshDatabase;
    use VisitsRolePages;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->admin = Admin::factory()->create()->user;
    }

    public function test_sign_up_cannot_create_an_admin_even_with_forged_fields(): void
    {
        // Sign-up allows five attempts a minute: four refused roles, then one forged form.
        foreach (['admin', 'ADMIN', ['admin'], ' admin'] as $i => $role) {
            $this->post(route('register.store'), $this->form("a{$i}@example.test", ['role' => $role]))->assertSessionHasErrors('role');
        }

        // A valid role plus forged extra fields: the account is a pending member, never an admin.
        $this->post(route('register.store'), $this->form('forged@example.test', [
            'role' => 'member', 'admin_slot' => 1, 'status' => 'active', 'is_admin' => 1, 'role_id' => 1, 'roles' => ['admin'],
        ]))->assertSessionHasNoErrors();

        $forged = User::where('email', 'forged@example.test')->sole();
        $this->assertSame([Role::Member, UserStatus::Pending, null], [$forged->role, $forged->status, $forged->admin_slot]);
        $this->assertSame(1, User::where('role', Role::Admin)->count());
    }

    public function test_no_screen_offers_the_admin_role(): void
    {
        $member = Member::factory()->create()->user;
        $instructor = Instructor::factory()->create()->user;
        $pages = [[null, route('register')], [$this->admin, route('admin.users.edit', $member)]];
        foreach (['admin.' => $this->admin, 'instructor.' => $instructor, 'member.' => $member] as $prefix => $user) {
            foreach ($this->urlsFor($prefix) as [, $url]) {
                $pages[] = [$user, $url];
            }
        }

        foreach ($pages as [$user, $url]) {
            $this->app['auth']->forgetGuards();
            $html = ($user ? $this->actingAs($user) : $this)->get($url)->getContent();
            $xpath = new DOMXPath(tap(new DOMDocument, fn ($dom) => @$dom->loadHTML($html)));

            $this->assertSame(0, $xpath->query('//*[@name="role"]//option[translate(@value, "ADMIN", "admin")="admin"] | //input[@name="role" and translate(@value, "ADMIN", "admin")="admin"]')->length, "{$url} offers the admin role.");
            $this->assertSame(0, $xpath->query('//a[contains(@href, "role=admin")]')->length, "{$url} links to an admin role filter.");
        }

        $this->actingAs($this->admin)->get(route('admin.users.index'))->assertDontSee($this->admin->email);
    }

    public function test_no_route_can_edit_deactivate_or_delete_the_admin(): void
    {
        $before = $this->admin->only(['username', 'email', 'phone', 'role', 'status']);
        $userRoutes = collect(Router::getRoutes()->getRoutes())->filter(fn (Route $route) => in_array('user', $route->parameterNames(), true));
        $this->assertGreaterThanOrEqual(7, $userRoutes->count());

        foreach ($userRoutes as $route) {
            $status = $this->actingAs($this->admin)->call($route->methods()[0], route($route->getName(), $this->admin), [
                'first_name' => 'X', 'last_name' => 'Y', 'email' => 'changed@example.test', 'role' => 'member', 'status' => 'inactive',
            ])->getStatusCode();
            $this->assertContains($status, [403, 404], "{$route->getName()} on the admin answered {$status}.");
        }

        // Their own profile form ignores role and status.
        $this->actingAs($this->admin)->put(route('profile.update'), ['first_name' => 'Club', 'last_name' => 'Admin', 'email' => $this->admin->email, 'phone' => $this->admin->phone, 'role' => 'member', 'status' => 'inactive']);

        $this->assertSame($before, User::find($this->admin->id)->only(['username', 'email', 'phone', 'role', 'status']));
    }

    public function test_the_admin_cannot_promote_another_account(): void
    {
        $member = Member::factory()->create()->user;

        $this->actingAs($this->admin)->put(route('admin.users.update', $member), [
            'first_name' => 'Nur', 'last_name' => 'Aina', 'email' => $member->email, 'role' => 'admin', 'admin_slot' => 1,
        ]);

        $this->assertSame(Role::Member, $member->fresh()->role);
        $this->assertSame(1, User::where('role', Role::Admin)->count());
    }

    public function test_the_database_rejects_a_second_admin_on_insert_and_update(): void
    {
        $this->assertThrows(fn () => DB::table('users')->insert([
            'username' => 'second', 'email' => 'second@example.test', 'password' => Hash::make('x'), 'role' => 'admin', 'status' => 'active',
        ]), QueryException::class);

        $member = Member::factory()->create()->user;
        $this->assertThrows(fn () => DB::table('users')->where('id', $member->id)->update(['role' => 'admin']), QueryException::class);

        $this->assertSame(1, DB::table('users')->where('role', 'admin')->count());
    }

    public function test_no_code_path_promotes_or_demotes_an_admin(): void
    {
        // The model: role and status are never mass assigned, and the guard refuses every change to the admin.
        $this->assertNull((new User(['role' => 'admin', 'status' => 'active']))->role);
        $member = Member::factory()->create()->user;
        $this->assertThrows(fn () => $member->forceFill(['role' => Role::Admin])->save(), SingleAdminViolation::class);
        $this->assertThrows(fn () => $this->admin->fresh()->forceFill(['role' => Role::Member])->save(), SingleAdminViolation::class);
        $this->assertThrows(fn () => $this->admin->fresh()->forceFill(['status' => UserStatus::Inactive])->save(), SingleAdminViolation::class);
        $this->assertThrows(fn () => $this->admin->fresh()->delete(), SingleAdminViolation::class);

        // The code: the only place in app/ that sets a role is sign-up, with a fixed instructor / member map.
        $writers = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path(), \FilesystemIterator::SKIP_DOTS)) as $file) {
            if (preg_match('/->role\s*=(?!=)|[\'"]role[\'"]\s*=>\s*(Role::(?!class)|[\'"]admin)|Role::Admin\s*[,\]]/', file_get_contents($file->getPathname()))) {
                $writers[] = str_replace(app_path().DIRECTORY_SEPARATOR, '', $file->getPathname());
            }
        }
        $this->assertSame(['Services'.DIRECTORY_SEPARATOR.'Auth'.DIRECTORY_SEPARATOR.'RegistrationService.php'], $writers);
        $this->assertStringContainsString("private const ROLES = ['instructor' => Role::Instructor, 'member' => Role::Member];", file_get_contents(app_path('Services/Auth/RegistrationService.php')));
    }

    private function form(string $email, array $overrides): array
    {
        return array_merge(['first_name' => 'Nur', 'last_name' => 'Aina', 'email' => $email, 'phone' => '012-3456789',
            'password' => 'Str0ng!pass', 'password_confirmation' => 'Str0ng!pass'], $overrides);
    }
}
