<?php

namespace Tests\Feature\Admin;

use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Models\Certification;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F6: the admin adds, edits and deletes an instructor's certifications. */
class CertificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_admin_adds_a_certification(): void
    {
        $instructor = $this->instructor();

        $this->asAdmin()->get(route('admin.certifications.create', $instructor))->assertOk()->assertSee('Add certification');
        $this->asAdmin()->post(route('admin.certifications.store', $instructor), $this->form())
            ->assertRedirect(route('admin.instructors.index', ['instructor' => $instructor->id]));

        $certification = $instructor->certifications()->sole();
        $this->assertSame('Lifeguard', $certification->name);
        $this->assertSame('2027-03-12', $certification->expiry_date->toDateString());
    }

    public function test_validation_rejects_an_expiry_date_before_the_issue_date(): void
    {
        $instructor = $this->instructor();

        $this->asAdmin()->post(route('admin.certifications.store', $instructor), $this->form(['issued_date' => '2026-05-01', 'expiry_date' => '2026-04-30']))
            ->assertSessionHasErrors(['expiry_date' => 'The expiry date must be after the issue date.']);
        $this->assertSame(0, $instructor->certifications()->count());

        $certification = $this->certification($instructor);
        $this->asAdmin()->put(route('admin.certifications.update', $certification), $this->form(['expiry_date' => '2020-01-01']))
            ->assertSessionHasErrors('expiry_date');
        $this->assertSame('2027-01-01', $certification->fresh()->expiry_date->toDateString());
    }

    public function test_name_and_dates_are_required(): void
    {
        $this->asAdmin()->post(route('admin.certifications.store', $this->instructor()), [])
            ->assertSessionHasErrors(['name', 'issued_date', 'expiry_date']);
    }

    public function test_the_admin_edits_a_certification(): void
    {
        $certification = $this->certification($this->instructor());

        $this->asAdmin()->get(route('admin.certifications.edit', $certification))->assertOk()->assertSee('value="2027-01-01"', false);
        $this->asAdmin()->put(route('admin.certifications.update', $certification), $this->form(['name' => 'Lifeguard (renewed)', 'expiry_date' => '2029-01-01']))
            ->assertRedirect(route('admin.instructors.index', ['instructor' => $certification->instructor_id]));

        $certification->refresh();
        $this->assertSame('Lifeguard (renewed)', $certification->name);
        $this->assertSame('2029-01-01', $certification->expiry_date->toDateString());
    }

    public function test_the_admin_deletes_a_certification_after_confirming(): void
    {
        $instructor = $this->instructor();
        $certification = $this->certification($instructor);
        $other = $this->certification($instructor, 'CPR');

        $html = $this->asAdmin()->get(route('admin.instructors.index', ['instructor' => $instructor->id]))->getContent();
        $this->assertMatchesRegularExpression('#data-confirm-dialog.*?Delete Lifeguard\?.*?action="'.preg_quote(route('admin.certifications.destroy', $certification), '#').'"#s', $html);

        $this->asAdmin()->delete(route('admin.certifications.destroy', $certification))->assertSessionHas('status');

        $this->assertModelMissing($certification);
        $this->assertModelExists($other);
    }

    public function test_the_panel_links_to_add_and_edit(): void
    {
        $instructor = $this->instructor();
        $certification = $this->certification($instructor);

        $this->asAdmin()->get(route('admin.instructors.index', ['instructor' => $instructor->id]))
            ->assertSee(route('admin.certifications.create', $instructor))
            ->assertSee(route('admin.certifications.edit', $certification));
    }

    private function form(array $overrides = []): array
    {
        return [...['name' => 'Lifeguard', 'issued_date' => '2025-03-12', 'expiry_date' => '2027-03-12'], ...$overrides];
    }

    private function certification(Instructor $instructor, string $name = 'Lifeguard'): Certification
    {
        return $instructor->certifications()->create(['name' => $name, 'issued_date' => '2025-01-01', 'expiry_date' => '2027-01-01']);
    }

    private function instructor(): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Aisha Rahman', 'status' => InstructorStatus::Active]);
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create());
    }
}
