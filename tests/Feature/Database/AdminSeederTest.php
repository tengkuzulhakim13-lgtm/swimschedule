<?php

namespace Tests\Feature\Database;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Admin;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'swimschedule.admin.username' => 'admin',
            'swimschedule.admin.email' => 'admin@example.test',
            'swimschedule.admin.password' => 'test-admin-password',
        ]);
    }

    public function test_seeding_creates_exactly_one_admin_with_a_profile(): void
    {
        $this->seed(AdminSeeder::class);

        $admin = User::where('role', Role::Admin)->sole();
        $this->assertSame('admin', $admin->username);
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertSame(UserStatus::Active, $admin->status);
        $this->assertTrue(Hash::check('test-admin-password', $admin->password));
        $this->assertNull($admin->telegram_chat_id);
        $this->assertTrue(Admin::sole()->user->is($admin));
    }

    public function test_running_the_seeder_again_does_not_create_a_second_admin(): void
    {
        $this->seed(AdminSeeder::class);
        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::where('role', Role::Admin)->count());
        $this->assertSame(1, Admin::count());
    }

    public function test_the_seeder_refuses_to_run_without_the_admin_settings(): void
    {
        config(['swimschedule.admin.password' => null]);

        try {
            $this->seed(AdminSeeder::class);
            $this->fail('The admin was seeded without a password.');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('ADMIN_PASSWORD', $e->getMessage());
        }

        $this->assertSame(0, User::count());
    }
}
