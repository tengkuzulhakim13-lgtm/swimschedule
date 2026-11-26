<?php

namespace Tests\Feature\Instructor;

use App\Models\Availability;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** G3: save, edit and delete own availability slots; nobody else's. */
class AvailabilityCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
    }

    public function test_a_slot_saves_for_the_signed_in_instructor(): void
    {
        $me = $this->instructor();
        $other = $this->instructor();

        $this->actingAs($me->user)->post(route('instructor.availability.store'), $this->form());

        $this->assertSame(1, $me->availabilities()->count());
        $this->assertSame(0, $other->availabilities()->count());
    }

    public function test_end_must_be_after_start_and_other_rules(): void
    {
        $me = $this->instructor();

        $this->actingAs($me->user)->post(route('instructor.availability.store'), $this->form(['start_time' => '17:00', 'end_time' => '16:00']))
            ->assertSessionHasErrors(['end_time' => 'The end time must be after the start time.']);
        $this->actingAs($me->user)->post(route('instructor.availability.store'), $this->form(['end_time' => '16:00']))->assertSessionHasErrors('end_time');
        $this->actingAs($me->user)->post(route('instructor.availability.store'), $this->form(['available_date' => '2026-11-30']))
            ->assertSessionHasErrors(['available_date' => 'Choose today or a later date.']);
        $this->actingAs($me->user)->post(route('instructor.availability.store'), $this->form(['quota' => 0]))->assertSessionHasErrors('quota');

        $this->assertSame(0, Availability::count());
    }

    public function test_an_own_slot_is_edited_and_deleted(): void
    {
        $me = $this->instructor();
        $slot = $this->slotFor($me);

        $this->actingAs($me->user)->get(route('instructor.availability.edit', $slot))->assertOk()->assertSee('Edit time slot')->assertSee('value="16:00"', false);
        $this->actingAs($me->user)->put(route('instructor.availability.update', $slot), $this->form(['start_time' => '09:00', 'end_time' => '10:30', 'quota' => 4]))
            ->assertRedirect(route('instructor.availability.index', ['date' => '2026-12-09']));
        $slot->refresh();
        $this->assertSame(['09:00:00', '10:30:00', 4], [substr($slot->start_time, 0, 8), substr($slot->end_time, 0, 8), $slot->quota]);

        $html = $this->actingAs($me->user)->get(route('instructor.availability.index', ['date' => '2026-12-09']))->getContent();
        $this->assertMatchesRegularExpression('#data-confirm-dialog.*?Delete this time slot\?.*?action="'.preg_quote(route('instructor.availability.destroy', $slot), '#').'"#s', $html);

        $this->actingAs($me->user)->delete(route('instructor.availability.destroy', $slot))->assertRedirect();
        $this->assertModelMissing($slot);
    }

    public function test_another_instructors_slot_cannot_be_opened_edited_or_deleted(): void
    {
        $me = $this->instructor();
        $theirs = $this->slotFor($this->instructor());

        $this->actingAs($me->user)->get(route('instructor.availability.edit', $theirs))->assertForbidden();
        $this->actingAs($me->user)->put(route('instructor.availability.update', $theirs), $this->form(['quota' => 1]))->assertForbidden();
        $this->actingAs($me->user)->delete(route('instructor.availability.destroy', $theirs))->assertForbidden();

        $this->assertModelExists($theirs);
        $this->assertSame(6, $theirs->fresh()->quota);
    }

    private function form(array $overrides = []): array
    {
        return [...['available_date' => '2026-12-09', 'start_time' => '16:00', 'end_time' => '17:00', 'quota' => 6], ...$overrides];
    }

    private function slotFor(Instructor $instructor): Availability
    {
        return $instructor->availabilities()->create(['available_date' => '2026-12-09', 'start_time' => '16:00:00', 'end_time' => '17:00:00', 'quota' => 6]);
    }

    private function instructor(): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Coach', 'status' => 'active']);
    }
}
