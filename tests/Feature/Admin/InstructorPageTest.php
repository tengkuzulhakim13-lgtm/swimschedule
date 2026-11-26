<?php

namespace Tests\Feature\Admin;

use App\Enums\ClassSessionStatus;
use App\Enums\InstructorStatus;
use App\Enums\Role;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** F5: instructors with certification status and weekly workload, and a detail panel for one instructor. */
class InstructorPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo(today()->startOfWeek()->addDays(2)->setTime(10, 0)); // a Wednesday
    }

    public function test_the_detail_panel_shows_only_the_selected_instructors_certifications(): void
    {
        $aisha = $this->instructor('Aisha Rahman', ['Lifeguard', 'Swim Coach Level 2']);
        $daniel = $this->instructor('Daniel Lim', ['First Aid and CPR']);

        $panel = $this->panel(['instructor' => $daniel->id]);

        $this->assertStringContainsString('Daniel Lim', $panel);
        $this->assertStringContainsString('First Aid and CPR', $panel);
        $this->assertStringNotContainsString('Lifeguard', $panel);
        $this->assertStringNotContainsString('Swim Coach Level 2', $panel);
        $this->assertSame($daniel->certifications->pluck('id')->all(), $this->certificationIds($panel));

        $panel = $this->panel(['instructor' => $aisha->id]);
        $this->assertEqualsCanonicalizing($aisha->certifications->pluck('id')->all(), $this->certificationIds($panel));
    }

    public function test_without_a_choice_the_first_instructor_is_shown(): void
    {
        $this->instructor('Zed Coach', ['Lifeguard']);
        $first = $this->instructor('Aisha Rahman', ['Swim Coach Level 2']);

        $this->assertMatchesRegularExpression('#data-detail-panel="'.$first->id.'"#', $this->page()->getContent());
    }

    public function test_an_unknown_instructor_id_is_refused(): void
    {
        $this->page(['instructor' => 999])->assertSessionHasErrors('instructor');
    }

    public function test_the_list_shows_the_most_urgent_certification_state(): void
    {
        $valid = $this->instructor('Valid Coach', ['A', 'B']);
        $soon = $this->instructor('Soon Coach', ['C']);
        $soon->certifications()->create(['name' => 'D', 'issued_date' => today()->subYear(), 'expiry_date' => today()->addDays(10)]);
        $expired = $this->instructor('Expired Coach', []);
        $expired->certifications()->create(['name' => 'E', 'issued_date' => today()->subYears(2), 'expiry_date' => today()->subDay()]);
        $none = $this->instructor('New Coach', []);

        $html = $this->page()->getContent();

        $this->assertMatchesRegularExpression('#data-instructor="'.$valid->id.'".*?2 valid#s', $html);
        $this->assertMatchesRegularExpression('#data-instructor="'.$soon->id.'".*?1 expiring soon#s', $html);
        $this->assertMatchesRegularExpression('#data-instructor="'.$expired->id.'".*?1 expired#s', $html);
        $this->assertMatchesRegularExpression('#data-instructor="'.$none->id.'".*?None#s', $html);
    }

    public function test_the_workload_counts_this_weeks_classes_that_are_not_cancelled(): void
    {
        $coach = $this->instructor('Busy Coach', []);
        $this->classOn($coach, today());
        $this->classOn($coach, today()->startOfWeek());
        $this->classOn($coach, today()->endOfWeek());
        $this->classOn($coach, today()->addWeek());
        $this->classOn($coach, today()->subWeek());
        $this->classOn($coach, today()->addDay(), ClassSessionStatus::Cancelled);

        $this->assertMatchesRegularExpression('#data-instructor="'.$coach->id.'".*?3 classes / week#s', $this->page()->getContent());
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/instructors'), '#').'"\s+aria-current="page"#', $this->page()->getContent());
    }

    private function page(array $query = [])
    {
        $admin = User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create();

        return $this->actingAs($admin)->get(route('admin.instructors.index', $query));
    }

    private function panel(array $query): string
    {
        preg_match('#<section[^>]*data-detail-panel=.*?</section>#s', $this->page($query)->assertOk()->getContent(), $panel);

        return $panel[0];
    }

    /** @return list<int> */
    private function certificationIds(string $html): array
    {
        preg_match_all('#data-certification="(\d+)"#', $html, $ids);

        return array_map('intval', $ids[1]);
    }

    /** @param  list<string>  $certifications */
    private function instructor(string $name, array $certifications): Instructor
    {
        $instructor = User::factory()->instructor()->create()->instructor()->create(['full_name' => $name, 'status' => InstructorStatus::Active]);

        foreach ($certifications as $certification) {
            $instructor->certifications()->create(['name' => $certification, 'issued_date' => today()->subYear(), 'expiry_date' => today()->addYear()]);
        }

        return $instructor->fresh('certifications');
    }

    private function classOn(Instructor $instructor, $date, ClassSessionStatus $status = ClassSessionStatus::Scheduled): void
    {
        ClassSession::factory()->for($instructor)->create(['session_date' => $date->toDateString()])
            ->forceFill(['status' => $status])->save();
    }
}
