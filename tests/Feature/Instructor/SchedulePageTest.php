<?php

namespace Tests\Feature\Instructor;

use App\Enums\ClassSessionStatus;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\PublicHoliday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** G4: my schedule shows only the signed-in instructor's sessions as a week grid, a month or a list, with holidays marked. */
class SchedulePageTest extends TestCase
{
    use RefreshDatabase;

    private Instructor $me;

    private Instructor $other;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 09:00:00'); // Wednesday
        $this->me = $this->instructor();
        $this->other = $this->instructor();
    }

    public function test_only_the_signed_in_instructors_sessions_appear_in_every_view(): void
    {
        $mine = $this->classFor($this->me, '2026-12-10', '16:00:00');
        $theirs = $this->classFor($this->other, '2026-12-10', '17:00:00', level: 'Competitive');

        foreach (['week', 'month', 'list'] as $view) {
            $html = $this->page(['view' => $view])->assertOk()->getContent();

            $this->assertStringContainsString($mine->skillLevel->name, $html, "{$view} view");
            $this->assertStringNotContainsString('Competitive', $html, "{$view} view shows another instructor's class.");
        }

        $this->assertStringContainsString('data-session="'.$mine->id.'"', $this->page(['view' => 'list'])->getContent());
        $this->assertStringContainsString(route('instructor.roster', ['session' => $mine->id]), $this->page(['view' => 'list'])->getContent(), 'Each listed class links to its roster.');
        $this->assertStringNotContainsString('data-session="'.$theirs->id.'"', $this->page(['view' => 'list'])->getContent());
    }

    public function test_the_week_grid_shows_the_week_with_sessions_at_their_start_time(): void
    {
        $this->classFor($this->me, '2026-12-10', '16:00:00');
        $this->classFor($this->me, '2026-12-14', '16:00:00'); // next week

        $html = $this->page()->getContent();

        $this->assertStringContainsString('7 - 13 Dec 2026', $html);
        $this->assertSame(1, substr_count($html, 'Pool '));
        $this->assertStringContainsString('4 PM', $html);
    }

    public function test_cancelled_sessions_are_shown_as_cancelled(): void
    {
        $this->classFor($this->me, '2026-12-10', '16:00:00')->forceFill(['status' => ClassSessionStatus::Cancelled])->save();

        $this->assertStringContainsString('data-cancelled', $this->page()->getContent());
        $this->assertStringContainsString('(cancelled)', $this->page(['view' => 'month'])->getContent());
        $this->assertMatchesRegularExpression('#data-session=.*?Cancelled#s', $this->page(['view' => 'list'])->getContent());
    }

    public function test_holidays_are_marked_in_the_week_header_and_the_month_view(): void
    {
        Http::fake();
        PublicHoliday::create(['holiday_date' => '2026-12-11', 'name' => 'Hari Keputeraan Sultan Selangor', 'is_subject_to_change' => false]);

        $this->assertMatchesRegularExpression('#<th scope="col" data-date="2026-12-11"\s+data-holiday="Hari Keputeraan Sultan Selangor"#', $this->page()->getContent());
        $this->assertMatchesRegularExpression('#data-date="2026-12-11"\s+data-holiday="Hari Keputeraan Sultan Selangor"#', $this->page(['view' => 'month'])->getContent());
        Http::assertNothingSent();
    }

    public function test_bad_view_is_refused_and_the_sidebar_item_is_a_link(): void
    {
        $this->page(['view' => 'year'])->assertSessionHasErrors('view');
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('instructor/schedule'), '#').'"\s+aria-current="page"#', $this->page()->getContent());
    }

    private function page(array $query = [])
    {
        return $this->actingAs($this->me->user)->get(route('instructor.schedule', $query));
    }

    private function classFor(Instructor $instructor, string $date, string $start, string $level = 'Beginner'): ClassSession
    {
        $session = ClassSession::factory()->for($instructor)->create(['session_date' => $date, 'start_time' => $start, 'end_time' => substr($start, 0, 2) + 1 .':00:00']);
        $session->skillLevel->update(['name' => $level.' '.$session->id]);

        return $session->fresh('skillLevel');
    }

    private function instructor(): Instructor
    {
        return User::factory()->instructor()->create()->instructor()->create(['full_name' => 'Coach', 'status' => 'active']);
    }
}
