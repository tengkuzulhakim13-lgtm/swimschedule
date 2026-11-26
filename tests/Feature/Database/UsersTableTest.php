<?php

namespace Tests\Feature\Database;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ValueError;

class UsersTableTest extends TestCase
{
    use RefreshDatabase;

    public function test_users_table_matches_architecture(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'id', 'username', 'email', 'email_verified_at', 'password', 'phone',
            'telegram_chat_id', 'telegram_linked_at', 'role', 'status', 'remember_token',
            'created_at', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('users', 'name'));
    }

    public function test_role_and_status_are_cast_to_enums(): void
    {
        $user = User::factory()->instructor()->pending()->create()->fresh();

        $this->assertSame(Role::Instructor, $user->role);
        $this->assertSame(UserStatus::Pending, $user->status);
    }

    public function test_the_database_rejects_an_unknown_role(): void
    {
        $this->expectException(QueryException::class);

        DB::table('users')->insert($this->row(['role' => 'superuser']));
    }

    public function test_the_database_rejects_an_unknown_status(): void
    {
        $this->expectException(QueryException::class);

        DB::table('users')->insert($this->row(['status' => 'banned']));
    }

    public function test_the_model_rejects_an_unknown_role(): void
    {
        $this->expectException(ValueError::class);

        $user = User::factory()->make();
        $user->role = 'superuser';
    }

    public function test_role_and_status_cannot_be_mass_assigned(): void
    {
        $user = new User(['username' => 'x', 'role' => 'admin', 'status' => 'active']);

        $this->assertNull($user->role);
        $this->assertNull($user->status);
    }

    public function test_username_email_and_telegram_chat_id_are_unique(): void
    {
        User::factory()->create(['username' => 'aina', 'email' => 'aina@example.com', 'telegram_chat_id' => '123']);

        foreach ([['username' => 'aina'], ['email' => 'aina@example.com'], ['telegram_chat_id' => '123']] as $duplicate) {
            try {
                DB::table('users')->insert($this->row($duplicate));
                $this->fail('Duplicate '.key($duplicate).' was accepted.');
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    /** A valid users row with the given overrides. */
    private function row(array $overrides = []): array
    {
        static $n = 0;
        $n++;

        return array_merge([
            'username' => "user{$n}",
            'email' => "user{$n}@example.com",
            'password' => 'hashed',
            'role' => 'member',
            'status' => 'active',
        ], $overrides);
    }
}
