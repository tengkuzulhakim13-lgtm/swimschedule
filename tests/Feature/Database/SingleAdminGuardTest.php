<?php

namespace Tests\Feature\Database;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Exceptions\SingleAdminViolation;
use App\Models\Admin;
use App\Models\ClassSession;
use App\Models\User;
use Closure;
use Database\Seeders\AdminSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** C9: no second admin can be saved, by any route; the admin cannot be demoted, deactivated or deleted. */
class SingleAdminGuardTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'swimschedule.admin.username' => 'admin',
            'swimschedule.admin.email' => 'admin@example.test',
            'swimschedule.admin.password' => 'test-admin-password',
        ]);
        $this->seed(AdminSeeder::class);
        $this->admin = User::where('role', Role::Admin)->sole();
    }

    public function test_the_application_refuses_a_second_admin_through_eloquent(): void
    {
        $routes = [
            'factory' => fn () => User::factory()->admin()->create(),
            'new model with role set' => function () {
                $user = new User(['username' => 'second', 'email' => 'second@example.test', 'password' => 'x']);
                $user->role = Role::Admin;
                $user->status = UserStatus::Active;
                $user->save();
            },
            'forceFill' => fn () => (new User)->forceFill([
                'username' => 'third', 'email' => 'third@example.test', 'password' => 'x', 'role' => 'admin', 'status' => 'active',
            ])->save(),
            'promoting a member' => function () {
                $member = User::factory()->create();
                $member->role = Role::Admin;
                $member->save();
            },
            'promoting through update()' => fn () => User::factory()->instructor()->create()->forceFill(['role' => 'admin'])->save(),
        ];

        foreach ($routes as $route => $attempt) {
            $this->assertRefused(SingleAdminViolation::class, $attempt, $route);
        }
    }

    public function test_the_database_refuses_a_second_admin_when_model_events_are_skipped(): void
    {
        $member = User::factory()->create();

        $routes = [
            'raw insert' => fn () => DB::table('users')->insert([
                'username' => 'raw', 'email' => 'raw@example.test', 'password' => 'x', 'role' => 'admin', 'status' => 'active',
            ]),
            'query builder update' => fn () => User::whereKey($member->id)->update(['role' => 'admin']),
            'saving quietly' => fn () => User::factory()->make()->forceFill(['role' => 'admin'])->saveQuietly(),
        ];

        foreach ($routes as $route => $attempt) {
            $this->assertRefused(QueryException::class, $attempt, $route);
        }
    }

    public function test_the_admin_cannot_be_demoted_deactivated_or_deleted(): void
    {
        $this->assertRefused(SingleAdminViolation::class, fn () => $this->admin->forceFill(['role' => 'member'])->save(), 'demote');
        $this->assertRefused(SingleAdminViolation::class, fn () => $this->admin->fresh()->forceFill(['status' => 'inactive'])->save(), 'deactivate');
        $this->assertRefused(SingleAdminViolation::class, fn () => $this->admin->fresh()->delete(), 'delete');

        $admin = $this->admin->fresh();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertSame(UserStatus::Active, $admin->status);
    }

    public function test_other_accounts_and_the_admin_profile_still_work(): void
    {
        $instructor = User::factory()->instructor()->pending()->create();
        $instructor->status = UserStatus::Active;
        $instructor->save();
        User::factory()->create()->delete();
        $this->admin->fresh()->update(['phone' => '012-3456789']);
        ClassSession::factory()->count(2)->create();

        $this->assertSame(1, User::where('role', Role::Admin)->count());
        $this->assertSame(1, Admin::count(), 'Factories must reuse the one admin profile.');
        $this->assertSame(1, $this->admin->fresh()->admin_slot);
        $this->assertNull($instructor->fresh()->admin_slot);
    }

    /** Runs $attempt and asserts it throws $exception and leaves exactly one admin. */
    private function assertRefused(string $exception, Closure $attempt, string $route): void
    {
        try {
            DB::transaction($attempt);
            $this->fail("A second admin or admin change was accepted through: {$route}.");
        } catch (QueryException|SingleAdminViolation $e) {
            $this->assertInstanceOf($exception, $e, "Wrong guard for: {$route}.");
        }

        $this->assertSame(1, User::where('role', Role::Admin)->count(), "Admin count changed through: {$route}.");
    }
}
