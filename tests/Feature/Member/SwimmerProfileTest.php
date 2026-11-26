<?php

namespace Tests\Feature\Member;

use App\Models\Member;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** H2: My swimmers. A member adds and edits only their own swimmers. */
class SwimmerProfileTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private SkillLevel $beginner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        $this->me = Member::factory()->create(['emergency_contact' => '013-1111111']);
        $this->beginner = SkillLevel::factory()->create(['name' => 'Beginner']);
    }

    public function test_the_page_shows_one_card_per_own_swimmer_with_age_and_level(): void
    {
        $aina = Swimmer::factory()->for($this->me)->for($this->beginner)->create(['full_name' => 'Nur Aina', 'date_of_birth' => '2018-03-01']);
        $theirs = Swimmer::factory()->create(['full_name' => 'Someone Else']);

        $html = $this->actingAs($this->me->user)->get(route('member.swimmers.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-swimmer="'.$aina->id.'"', $html);
        $this->assertStringContainsString('Age 8 - Beginner', $html);
        $this->assertStringContainsString('href="'.route('member.swimmers.edit', $aina).'#swimmer-form"', $html);
        $this->assertStringNotContainsString('data-swimmer="'.$theirs->id.'"', $html);
        $this->assertStringNotContainsString('Someone Else', $html);
        $this->assertStringContainsString('Add swimmer', $html);
    }

    public function test_a_member_adds_a_swimmer_to_their_own_account(): void
    {
        $other = Member::factory()->create();

        $this->actingAs($this->me->user)->post(route('member.swimmers.store'), $this->form(['member_id' => $other->id]))
            ->assertRedirect(route('member.swimmers.index'))
            ->assertSessionHas('status', 'Adam Aziz was added.');

        $swimmer = Swimmer::sole();
        $this->assertSame($this->me->id, $swimmer->member_id, 'A posted member_id is ignored.');
        $this->assertSame('2019-05-20', $swimmer->date_of_birth->toDateString());
        $this->assertSame($this->beginner->id, $swimmer->skill_level_id);
        $this->assertSame('012-3456789', $this->me->fresh()->emergency_contact);
    }

    public function test_the_form_rules(): void
    {
        $this->actingAs($this->me->user)->post(route('member.swimmers.store'), $this->form(['date_of_birth' => '2026-12-10']))
            ->assertSessionHasErrors(['date_of_birth' => 'The date of birth cannot be in the future.']);
        $this->post(route('member.swimmers.store'), $this->form(['date_of_birth' => '2026-12-09']))->assertSessionHasNoErrors();
        $this->post(route('member.swimmers.store'), ['full_name' => '', 'date_of_birth' => '', 'skill_level_id' => '', 'emergency_contact' => ''])
            ->assertSessionHasErrors(['full_name', 'date_of_birth', 'skill_level_id', 'emergency_contact']);
        $this->post(route('member.swimmers.store'), $this->form(['skill_level_id' => 999, 'emergency_contact' => 'call me']))
            ->assertSessionHasErrors(['skill_level_id', 'emergency_contact']);

        $this->assertSame(1, Swimmer::count());
    }

    public function test_a_member_edits_their_own_swimmer(): void
    {
        $aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $advanced = SkillLevel::factory()->create(['name' => 'Advanced']);

        $this->actingAs($this->me->user)->get(route('member.swimmers.edit', $aina))
            ->assertOk()->assertSee('Edit Nur Aina')->assertSee('value="Nur Aina"', false);

        $this->put(route('member.swimmers.update', $aina), $this->form(['full_name' => 'Nur Aina Aziz', 'skill_level_id' => $advanced->id]))
            ->assertRedirect(route('member.swimmers.index'));

        $this->assertSame('Nur Aina Aziz', $aina->fresh()->full_name);
        $this->assertSame($advanced->id, $aina->fresh()->skill_level_id);
        $this->assertSame($this->me->id, $aina->fresh()->member_id);
    }

    public function test_a_member_cannot_see_or_edit_another_members_swimmer(): void
    {
        $theirs = Swimmer::factory()->create(['full_name' => 'Someone Else']);

        $this->actingAs($this->me->user)->get(route('member.swimmers.edit', $theirs))->assertForbidden();
        $this->put(route('member.swimmers.update', $theirs), $this->form())->assertForbidden();

        $this->assertSame('Someone Else', $theirs->fresh()->full_name);
        $this->assertNotSame('012-3456789', $theirs->member->fresh()->emergency_contact);
    }

    public function test_there_is_no_delete_and_the_sidebar_links_to_the_page(): void
    {
        $this->assertFalse(Route::has('member.swimmers.destroy'));

        $html = $this->actingAs($this->me->user)->get(route('member.dashboard'))->getContent();
        $this->assertStringContainsString('href="'.route('member.swimmers.index').'"', $html);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Adam Aziz',
            'date_of_birth' => '2019-05-20',
            'skill_level_id' => $this->beginner->id,
            'emergency_contact' => '012-3456789',
        ], $overrides);
    }
}
