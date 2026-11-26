<?php

namespace Tests\Feature\Database;

use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReferenceTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_tables_match_architecture(): void
    {
        $this->assertTrue(Schema::hasColumns('skill_levels', ['id', 'name', 'description', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('pools', ['id', 'name', 'lane_count', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('packages', ['id', 'name', 'fee', 'total_classes', 'skill_level_id', 'created_at', 'updated_at']));
    }

    public function test_duplicate_names_are_rejected(): void
    {
        $skillLevel = SkillLevel::factory()->create(['name' => 'Beginner']);
        Pool::factory()->create(['name' => 'Pool A']);
        Package::factory()->create(['name' => 'Learn to Swim']);

        $duplicates = [
            'skill_levels' => ['name' => 'Beginner'],
            'pools' => ['name' => 'Pool A', 'lane_count' => 6],
            'packages' => ['name' => 'Learn to Swim', 'fee' => '100.00', 'skill_level_id' => $skillLevel->id],
        ];

        foreach ($duplicates as $table => $row) {
            try {
                DB::table($table)->insert($row);
                $this->fail("A duplicate name was accepted in [{$table}].");
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_a_package_has_ten_classes_by_default(): void
    {
        $skillLevel = SkillLevel::factory()->create();

        DB::table('packages')->insert(['name' => 'Starter', 'fee' => '150', 'skill_level_id' => $skillLevel->id]);

        $this->assertSame(10, Package::where('name', 'Starter')->first()->total_classes);
    }

    public function test_a_package_keeps_its_fee_in_ringgit_and_belongs_to_a_skill_level(): void
    {
        $package = Package::factory()->create(['fee' => 150])->fresh();

        $this->assertSame('150.00', $package->fee);
        $this->assertInstanceOf(SkillLevel::class, $package->skillLevel);
        $this->assertTrue($package->skillLevel->packages->first()->is($package));
    }

    public function test_a_package_needs_an_existing_skill_level(): void
    {
        $this->expectException(QueryException::class);

        DB::table('packages')->insert(['name' => 'Orphan', 'fee' => '150', 'skill_level_id' => 999]);
    }
}
