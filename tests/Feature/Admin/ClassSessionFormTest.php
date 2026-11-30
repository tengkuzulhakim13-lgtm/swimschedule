<?php

namespace Tests\Feature\Admin;

use App\Enums\ClassSessionStatus;
use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\Pool;
use App\Models\PublicHoliday;
use App\Models\SkillLevel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** F10: create and edit a class session. */
class ClassSessionFormTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests(); // pages and forms never call the holidays API
    }

    public function test_a_valid_session_saves_with_the_admin_as_creator(): void
    {
        $form = $this->form();

        $this->asAdmin()->post(route('admin.sessions.store'), $form)
            ->assertRedirect(route('admin.sessions.index'))
            ->assertSessionHas('status')
            ->assertSessionMissing('holiday_warning');

        $session = ClassSession::sole();
        $this->assertSame($this->admin()->admin->id, $session->created_by);
        $this->assertSame(ClassSessionStatus::Scheduled, $session->status);
        $this->assertSame($form['instructor_id'], $session->instructor_id);
        $this->assertSame('2026-12-08', $session->session_date->toDateString());
        $this->assertSame(['16:00:00', '17:00:00'], [substr($session->start_time, 0, 8), substr($session->end_time, 0, 8)]);
        $this->assertSame(6, $session->capacity);
    }

    public function test_invalid_input_shows_errors(): void
    {
        $this->asAdmin()->post(route('admin.sessions.store'), [])
            ->assertSessionHasErrors(['skill_level_id', 'instructor_id', 'pool_id', 'session_date', 'start_time', 'end_time', 'capacity']);

        $this->asAdmin()->post(route('admin.sessions.store'), $this->form(['start_time' => '17:00', 'end_time' => '16:00']))
            ->assertSessionHasErrors(['end_time' => 'The end time must be after the start time.']);
        $this->asAdmin()->post(route('admin.sessions.store'), $this->form(['end_time' => '16:00']))->assertSessionHasErrors('end_time');
        $this->asAdmin()->post(route('admin.sessions.store'), $this->form(['capacity' => 0]))
            ->assertSessionHasErrors(['capacity' => 'The capacity must be above zero.']);
        $this->asAdmin()->post(route('admin.sessions.store'), $this->form(['session_date' => 'next week']))->assertSessionHasErrors('session_date');

        $this->assertSame(0, ClassSession::count());
    }

    public function test_an_inactive_instructor_cannot_be_assigned_or_chosen(): void
    {
        $inactive = User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Resting Coach', 'status' => InstructorStatus::Inactive]);

        $this->asAdmin()->post(route('admin.sessions.store'), $this->form(['instructor_id' => $inactive->id]))
            ->assertSessionHasErrors(['instructor_id' => 'Choose an active instructor.']);
        $this->assertSame(0, ClassSession::count());

        $this->asAdmin()->get(route('admin.sessions.index'))->assertDontSee('Resting Coach');
    }

    public function test_a_date_on_a_seeded_holiday_shows_the_warning_and_still_saves(): void
    {
        PublicHoliday::factory()->create(['holiday_date' => '2026-12-25', 'name' => 'Hari Krismas']);

        $this->asAdmin()->post(route('admin.sessions.store'), $this->form(['session_date' => '2026-12-25']))
            ->assertRedirect(route('admin.sessions.index'))
            ->assertSessionHas('holiday_warning', fn (string $warning) => str_contains($warning, 'Hari Krismas'));

        $this->assertSame(1, ClassSession::whereDate('session_date', '2026-12-25')->count());
        $this->asAdmin()->get(route('admin.sessions.index'))
            ->assertSee('data-holiday-banner', false)
            ->assertSee('Hari Krismas');
    }

    public function test_the_form_knows_the_holidays_for_the_live_warning(): void
    {
        $this->travelTo('2026-12-01');
        PublicHoliday::factory()->create(['holiday_date' => '2026-12-25', 'name' => 'Hari Krismas']);

        $html = $this->asAdmin()->get(route('admin.sessions.index'))->getContent();

        $this->assertMatchesRegularExpression('#x-data="holidayWarning\(.*2026-12-25.*Hari Krismas#', html_entity_decode($html));
    }

    public function test_an_existing_session_is_edited(): void
    {
        $session = ClassSession::factory()->create(['session_date' => '2026-12-08', 'start_time' => '16:00:00', 'end_time' => '17:00:00']);
        $session->instructor->forceFill(['status' => InstructorStatus::Active])->save();

        $this->asAdmin()->get(route('admin.sessions.edit', $session))->assertOk()->assertSee('value="16:00"', false);
        $this->asAdmin()->put(route('admin.sessions.update', $session), $this->form(['instructor_id' => $session->instructor_id, 'capacity' => 8, 'start_time' => '09:00', 'end_time' => '10:30']))
            ->assertRedirect(route('admin.sessions.index'));

        $session->refresh();
        $this->assertSame(8, $session->capacity);
        $this->assertSame('09:00:00', substr($session->start_time, 0, 8));
        $this->assertSame('10:30:00', substr($session->end_time, 0, 8));
    }

    public function test_a_cancelled_session_cannot_be_edited(): void
    {
        $session = ClassSession::factory()->create();
        $session->forceFill(['status' => ClassSessionStatus::Cancelled])->save();

        $this->asAdmin()->get(route('admin.sessions.edit', $session))->assertForbidden();
        $this->asAdmin()->put(route('admin.sessions.update', $session), $this->form())->assertForbidden();
    }

    public function test_no_conflict_banner_shows_until_a_save_is_refused(): void
    {
        // K1 replaced the F10 placeholder: the banner appears only with a real conflict (see ConflictCheckTest).
        $html = $this->asAdmin()->get(route('admin.sessions.index'))->getContent();

        $this->assertStringNotContainsString('data-conflict-banner', $html);
        $this->assertStringNotContainsString('Conflict check is not switched on yet', $html);
    }

    private function form(array $overrides = []): array
    {
        $instructor = Instructor::where('status', InstructorStatus::Active)->first()
            ?? User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Aisha Rahman', 'status' => InstructorStatus::Active]);

        return [...[
            'skill_level_id' => SkillLevel::first()?->id ?? SkillLevel::factory()->create()->id,
            'instructor_id' => $instructor->id,
            'pool_id' => Pool::first()?->id ?? Pool::factory()->create()->id,
            'session_date' => '2026-12-08',
            'start_time' => '16:00',
            'end_time' => '17:00',
            'capacity' => 6,
        ], ...$overrides];
    }

    private function asAdmin(): static
    {
        return $this->actingAs($this->admin());
    }

    private function admin(): User
    {
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();
        $admin->admin ?? $admin->admin()->create(['full_name' => 'Club Admin']);

        return $admin->fresh();
    }
}
