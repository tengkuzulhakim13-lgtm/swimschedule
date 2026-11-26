<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Enrolment;
use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F8: add and edit skill levels, pools and packages. */
class ClassSetupFormsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_skill_level_is_created_and_edited(): void
    {
        $this->asAdmin()->get(route('admin.skill-levels.create'))->assertOk();
        $this->asAdmin()->post(route('admin.skill-levels.store'), ['name' => 'Competitive', 'description' => 'Race training'])
            ->assertRedirect(route('admin.class-setup'));
        $level = SkillLevel::where('name', 'Competitive')->sole();

        $this->asAdmin()->get(route('admin.skill-levels.edit', $level))->assertOk()->assertSee('value="Competitive"', false);
        $this->asAdmin()->put(route('admin.skill-levels.update', $level), ['name' => 'Squad', 'description' => null]);
        $this->assertSame('Squad', $level->fresh()->name);
    }

    public function test_a_pool_is_created_and_edited(): void
    {
        $this->asAdmin()->post(route('admin.pools.store'), ['name' => 'Pool D', 'lane_count' => 5])->assertRedirect(route('admin.class-setup'));
        $pool = Pool::where('name', 'Pool D')->sole();

        $this->asAdmin()->put(route('admin.pools.update', $pool), ['name' => 'Pool D', 'lane_count' => 6])->assertSessionHasNoErrors();
        $this->assertSame(6, $pool->fresh()->lane_count);

        $this->asAdmin()->put(route('admin.pools.update', $pool), ['name' => 'Pool D', 'lane_count' => 0])->assertSessionHasErrors('lane_count');
    }

    public function test_a_package_is_created_with_10_classes_by_default_and_edited(): void
    {
        $level = SkillLevel::factory()->create(['name' => 'Beginner']);

        $html = $this->asAdmin()->get(route('admin.packages.create'))->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#name="total_classes"\s+type="number"\s+value="10"#', $html);
        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level))->assertRedirect(route('admin.class-setup'));
        $package = Package::where('name', 'Learn to Swim')->sole();
        $this->assertSame('150.50', $package->fee);
        $this->assertSame(10, $package->total_classes);
        $this->assertTrue($package->skillLevel->is($level));

        $this->asAdmin()->put(route('admin.packages.update', $package), $this->package($level, ['fee' => '175', 'total_classes' => 8]))->assertSessionHasNoErrors();
        $package->refresh();
        $this->assertSame('175.00', $package->fee);
        $this->assertSame(8, $package->total_classes);
    }

    public function test_duplicate_names_are_rejected_ignoring_case(): void
    {
        $level = SkillLevel::factory()->create(['name' => 'Beginner']);
        $pool = Pool::factory()->create(['name' => 'Pool A']);
        Package::factory()->create(['name' => 'Learn to Swim', 'skill_level_id' => $level->id]);

        $this->asAdmin()->post(route('admin.skill-levels.store'), ['name' => 'BEGINNER'])->assertSessionHasErrors('name');
        $this->asAdmin()->post(route('admin.pools.store'), ['name' => 'pool a', 'lane_count' => 4])->assertSessionHasErrors('name');
        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level, ['name' => 'learn TO swim']))->assertSessionHasErrors('name');

        $this->asAdmin()->put(route('admin.pools.update', $pool), ['name' => 'POOL A', 'lane_count' => 6])->assertSessionHasNoErrors();
        $this->assertSame('POOL A', $pool->fresh()->name, 'A row may keep (or recase) its own name.');
    }

    public function test_a_fee_cannot_be_negative_and_classes_must_be_at_least_1(): void
    {
        $level = SkillLevel::factory()->create();

        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level, ['fee' => '-1']))
            ->assertSessionHasErrors(['fee' => 'The fee cannot be negative.']);
        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level, ['total_classes' => 0]))
            ->assertSessionHasErrors(['total_classes' => 'A package needs at least 1 class.']);
        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level, ['fee' => '10.555']))->assertSessionHasErrors('fee');
        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level, ['skill_level_id' => 999]))->assertSessionHasErrors('skill_level_id');
        $this->assertSame(0, Package::count());

        $this->asAdmin()->post(route('admin.packages.store'), $this->package($level, ['fee' => '0']))->assertSessionHasNoErrors();
    }

    public function test_the_number_of_classes_is_locked_once_a_package_has_enrolments(): void
    {
        $enrolment = Enrolment::factory()->create();
        $package = $enrolment->package;
        $classes = $package->total_classes;

        $this->asAdmin()->get(route('admin.packages.edit', $package))->assertSee('Locked: this package already has enrolments.');
        $this->asAdmin()->put(route('admin.packages.update', $package), $this->package($package->skillLevel, ['name' => $package->name, 'total_classes' => $classes + 2]))
            ->assertSessionHasErrors(['total_classes' => 'This package already has enrolments, so its number of classes cannot change. Create a new package for a different number of classes.']);
        $this->assertSame($classes, $package->fresh()->total_classes);

        $this->asAdmin()->put(route('admin.packages.update', $package), $this->package($package->skillLevel, ['name' => $package->name, 'fee' => '99', 'total_classes' => $classes]))
            ->assertSessionHasNoErrors();
        $this->assertSame('99.00', $package->fresh()->fee, 'The fee can still change.');
    }

    public function test_the_setup_page_links_to_every_form(): void
    {
        $level = SkillLevel::factory()->create();
        $pool = Pool::factory()->create();
        $package = Package::factory()->create(['skill_level_id' => $level->id]);

        $this->asAdmin()->get(route('admin.class-setup'))
            ->assertSee(route('admin.skill-levels.edit', $level))
            ->assertSee(route('admin.pools.edit', $pool))
            ->assertSee(route('admin.packages.edit', $package))
            ->assertSee(route('admin.skill-levels.create'))
            ->assertSee(route('admin.pools.create'))
            ->assertSee(route('admin.packages.create'));
    }

    private function package(SkillLevel $level, array $overrides = []): array
    {
        return [...['name' => 'Learn to Swim', 'fee' => '150.50', 'total_classes' => 10, 'skill_level_id' => $level->id], ...$overrides];
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create());
    }
}
