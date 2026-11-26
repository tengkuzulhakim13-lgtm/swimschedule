<?php

namespace Tests\Feature\Database;

use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Models\Admin;
use App\Models\Instructor;
use App\Models\Member;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RoleProfilesTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_tables_match_architecture(): void
    {
        $this->assertTrue(Schema::hasColumns('admins', ['id', 'user_id', 'full_name', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('instructors', ['id', 'user_id', 'full_name', 'bio', 'status', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('members', ['id', 'user_id', 'full_name', 'emergency_contact', 'created_at', 'updated_at']));
    }

    public function test_each_role_reaches_its_profile_through_the_user(): void
    {
        $profiles = [
            'admin' => [Admin::factory()->create(), Role::Admin],
            'instructor' => [Instructor::factory()->create(), Role::Instructor],
            'member' => [Member::factory()->create(), Role::Member],
        ];

        foreach ($profiles as $relation => [$profile, $role]) {
            $user = $profile->user->fresh();

            $this->assertSame($role, $user->role);
            $this->assertTrue($user->{$relation}->is($profile), "User cannot reach its {$relation} profile.");
            $this->assertTrue($profile->user->is($user));
        }
    }

    public function test_instructor_status_is_an_enum(): void
    {
        $this->assertSame(InstructorStatus::Active, Instructor::factory()->create()->fresh()->status);
    }

    public function test_a_user_has_at_most_one_profile_per_table(): void
    {
        $member = Member::factory()->create();

        $this->expectException(QueryException::class);

        Member::factory()->create(['user_id' => $member->user_id]);
    }
}
