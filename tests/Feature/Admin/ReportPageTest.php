<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\SkillLevel;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F16: the reports numbers, chart, workload and summary match the seeded data for the chosen month and level. */
class ReportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        config(['swimschedule.sample_password' => 'test-sample-password']);
        $this->seed(DatabaseSeeder::class);
    }

    public function test_the_totals_match_the_seeded_data_for_each_month(): void
    {
        foreach ([now()->subMonth(), now(), now()->addMonth()] as $month) {
            $expected = $this->expected($month->format('Y-m'));
            $html = $this->page(['month' => $month->format('Y-m')])->assertOk()->getContent();

            $this->assertCard($html, 'Total bookings', (string) $expected['bookings']);
            $this->assertCard($html, 'Attendance rate', $expected['attendance']);
            $this->assertCard($html, 'Class utilization', $expected['utilization']);
            $this->assertCard($html, 'Revenue', 'RM '.$expected['revenue']);
            $this->assertSame($expected['bookings'], array_sum($this->bars($html)), 'The weekly bars add up to the total.');
        }
    }

    public function test_a_level_chip_limits_every_number_to_that_level(): void
    {
        $beginner = SkillLevel::where('name', 'Beginner')->value('id');
        $expected = $this->expected(now()->format('Y-m'), $beginner);

        $html = $this->page(['level' => $beginner])->getContent();

        $this->assertCard($html, 'Total bookings', (string) $expected['bookings']);
        $this->assertCard($html, 'Revenue', 'RM '.$expected['revenue']);
        $this->assertStringContainsString('data-level="Beginner"', $html);
        $this->assertStringNotContainsString('data-level="Advanced"', $html);
    }

    public function test_the_summary_and_workload_match_the_classes(): void
    {
        $month = now()->subMonth()->format('Y-m');
        $html = $this->page(['month' => $month])->getContent();

        foreach (SkillLevel::all() as $level) {
            $sessions = $this->sessionsQuery($month, $level->id)->count();
            $this->assertMatchesRegularExpression('#data-level="'.$level->name.'">.*?<td[^>]*>\s*'.$level->name.'\s*</td>\s*<td[^>]*>\s*'.$sessions.'\s*</td>#s', $html);
        }

        $total = $this->sessionsQuery($month)->count();
        preg_match('#data-workload.*?</section>#s', $html, $workload);
        preg_match_all('#<span class="text-muted">(\d+)</span>#', $workload[0], $counts);
        $this->assertSame($total, array_sum(array_map('intval', $counts[1])));
    }

    public function test_filters_are_validated_and_exports_are_disabled(): void
    {
        $this->page(['month' => 'november'])->assertSessionHasErrors('month');
        $this->page(['level' => 999])->assertSessionHasErrors('level');

        $html = $this->page()->getContent();
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*disabled[^>]*>Export PDF</button>#', $html);
        $this->assertMatchesRegularExpression('#<button type="button"[^>]*disabled[^>]*>Export Excel</button>#', $html);
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/reports'), '#').'"\s+aria-current="page"#', $html);
    }

    /** Independent of the service: plain queries over the seeded tables. */
    private function expected(string $month, ?int $level = null): array
    {
        $bookings = DB::table('bookings')->whereIn('class_session_id', $this->sessionsQuery($month, $level)->pluck('id'))->where('status', '!=', 'cancelled');
        $present = (clone $bookings)->where('attendance_status', 'present')->count();
        $marked = (clone $bookings)->whereNotNull('attendance_status')->count();
        $capacity = (int) $this->sessionsQuery($month, $level)->sum('capacity');
        $start = "{$month}-01 00:00:00";
        $end = date('Y-m-t 23:59:59', strtotime($start));
        $revenue = DB::table('payments')->join('enrolments', 'enrolments.id', '=', 'payments.enrolment_id')->join('packages', 'packages.id', '=', 'enrolments.package_id')
            ->where('payments.status', 'paid')->whereBetween('payments.paid_at', [$start, $end])
            ->when($level, fn ($q) => $q->where('packages.skill_level_id', $level))->sum('payments.amount');

        return [
            'bookings' => $bookings->count(),
            'attendance' => $marked === 0 ? 'None yet' : round($present / $marked * 100).'%',
            'utilization' => $capacity === 0 ? 'None yet' : round($bookings->count() / $capacity * 100).'%',
            'revenue' => number_format((float) $revenue, 2),
        ];
    }

    private function sessionsQuery(string $month, ?int $level = null)
    {
        return DB::table('class_sessions')->where('status', '!=', 'cancelled')
            ->whereRaw("strftime('%Y-%m', session_date) = ?", [$month])
            ->when($level, fn ($q) => $q->where('skill_level_id', $level));
    }

    private function assertCard(string $html, string $label, string $value): void
    {
        $this->assertMatchesRegularExpression('#>'.preg_quote($label, '#').'</p>\s*<p[^>]*>'.preg_quote($value, '#').'</p>#', $html, "{$label} should be {$value}.");
    }

    /** @return list<int> */
    private function bars(string $html): array
    {
        preg_match_all('#data-bar="(\d+)"#', $html, $bars);

        return array_map('intval', $bars[1]);
    }

    private function page(array $query = [])
    {
        return $this->actingAs(User::where('role', Role::Admin)->sole())->get(route('admin.reports', $query));
    }
}
