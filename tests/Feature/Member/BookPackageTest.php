<?php

namespace Tests\Feature\Member;

use App\Models\Member;
use App\Models\Package;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H3: booking step 1, select package. The swimmer and package are kept in the session; ownership is checked every time. */
class BookPackageTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private Package $learn;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->me = Member::factory()->create(['full_name' => 'Farah Aziz']);
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $this->learn = Package::factory()->for(SkillLevel::factory()->state(['name' => 'Beginner']))->create(['name' => 'Learn to Swim', 'fee' => '150.00', 'total_classes' => 10]);
        Package::factory()->for(SkillLevel::factory()->state(['name' => 'Intermediate']))->create(['name' => 'Stroke Clinic', 'fee' => '200.00']);
        Package::factory()->for(SkillLevel::factory()->state(['name' => 'Advanced']))->create(['name' => 'Competitive', 'fee' => '250.00']);
    }

    public function test_the_page_shows_three_package_cards_with_price_classes_and_difficulty(): void
    {
        $html = $this->actingAs($this->me->user)->get(route('member.book.package'))->assertOk()->getContent();

        $this->assertSame(3, substr_count($html, 'data-package="'));
        $this->assertMatchesRegularExpression('#data-package="'.$this->learn->id.'".*?Learn to Swim.*?RM 150\.00.*?/ 10 classes.*?Difficulty: Beginner#s', $html);
        $this->assertStringContainsString('aria-current="step"', $html);
        $this->assertStringContainsString('Continue to class selection', $html);
    }

    public function test_the_swimmer_picker_lists_only_own_swimmers_and_the_book_class_button_preselects_one(): void
    {
        $adam = Swimmer::factory()->for($this->me)->create(['full_name' => 'Adam Aziz']);
        Swimmer::factory()->create(['full_name' => 'Someone Else']);

        $html = $this->actingAs($this->me->user)->get(route('member.book.package', ['swimmer' => $adam->id]))->assertOk()->getContent();

        $this->assertStringContainsString('Nur Aina', $html);
        $this->assertStringNotContainsString('Someone Else', $html);
        $this->assertMatchesRegularExpression('#<option value="'.$adam->id.'"\s+selected#', $html);

        $cards = $this->get(route('member.swimmers.index'))->getContent();
        $this->assertStringContainsString('href="'.route('member.book.package', ['swimmer' => $adam->id]).'"', $cards);
    }

    public function test_another_members_swimmer_is_refused_in_the_url_and_on_continue(): void
    {
        $theirs = Swimmer::factory()->create();

        $this->actingAs($this->me->user)->get(route('member.book.package', ['swimmer' => $theirs->id]))->assertForbidden();
        $this->post(route('member.book.package.store'), ['swimmer_id' => $theirs->id, 'package_id' => $this->learn->id])->assertForbidden();

        $this->assertNull(session('booking'));
    }

    public function test_continuing_without_a_package_is_refused(): void
    {
        $this->actingAs($this->me->user)->post(route('member.book.package.store'), ['swimmer_id' => $this->aina->id])
            ->assertSessionHasErrors(['package_id' => 'Choose a package to continue.']);
        $this->post(route('member.book.package.store'), ['swimmer_id' => $this->aina->id, 'package_id' => 999])
            ->assertSessionHasErrors('package_id');

        $this->assertNull(session('booking'));
    }

    public function test_continuing_remembers_the_swimmer_and_package_in_the_session(): void
    {
        $this->actingAs($this->me->user)->post(route('member.book.package.store'), ['swimmer_id' => $this->aina->id, 'package_id' => $this->learn->id])
            ->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(['swimmer_id' => $this->aina->id, 'package_id' => $this->learn->id, 'session_ids' => []], session('booking'));

        $html = $this->get(route('member.book.package'))->getContent();
        $this->assertMatchesRegularExpression('#<option value="'.$this->aina->id.'"\s+selected#', $html);
        $this->assertMatchesRegularExpression('#value="'.$this->learn->id.'"[^>]*checked#', $html);
    }

    public function test_a_swimmer_in_the_session_that_is_not_the_members_is_dropped(): void
    {
        $theirs = Swimmer::factory()->create();

        $this->actingAs($this->me->user)->withSession(['booking' => ['swimmer_id' => $theirs->id, 'package_id' => $this->learn->id, 'session_ids' => []]])
            ->get(route('member.book.package'))->assertOk()->assertDontSee('value="'.$theirs->id.'" selected', false);

        $this->assertNull(session('booking'));
    }
}
