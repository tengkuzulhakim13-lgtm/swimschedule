<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\PublicHoliday;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F18: the stored public holidays for one year, in date order; the table is read, the API never called. */
class HolidayPageTest extends TestCase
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

    public function test_the_table_lists_the_seeded_holidays_for_the_chosen_year_in_date_order(): void
    {
        foreach ([now()->year, now()->year + 1] as $year) {
            $expected = PublicHoliday::whereYear('holiday_date', $year)->orderBy('holiday_date')->get()
                ->map(fn ($holiday) => $holiday->holiday_date->toDateString())->all();

            $html = $this->page(['year' => $year])->assertOk()->getContent();
            preg_match_all('#data-holiday="([\d-]+)"#', $html, $rows);

            $this->assertNotEmpty($expected);
            $this->assertSame($expected, $rows[1], "Holidays of {$year} in date order.");
        }
    }

    public function test_this_year_is_the_default_and_years_without_holidays_are_empty(): void
    {
        $html = $this->page()->getContent();
        $this->assertStringContainsString('Holidays in '.now()->year, $html);
        $this->assertStringContainsString('data-holiday="'.now()->year.'-', $html);

        $this->page(['year' => 2001])->assertSee('No holidays stored for 2001.');
        $this->page(['year' => 'next'])->assertSessionHasErrors('year');
    }

    public function test_a_date_subject_to_change_is_marked(): void
    {
        PublicHoliday::create(['holiday_date' => now()->year.'-03-31', 'name' => 'Hari Raya Aidilfitri', 'is_subject_to_change' => true]);

        $html = $this->page()->getContent();

        $this->assertMatchesRegularExpression('#data-holiday="'.now()->year.'-03-31".*?Hari Raya Aidilfitri.*?Date subject to change#s', $html);
        $this->assertSame(1, substr_count($html, 'Date subject to change'));
    }

    public function test_the_page_makes_no_http_call_and_sync_posts_to_the_sync_route(): void
    {
        Http::fake();

        $html = $this->page()->getContent();

        Http::assertNothingSent();
        $this->assertMatchesRegularExpression('#<form method="POST" action="'.preg_quote(route('admin.holidays.sync'), '#').'"[^>]*>.*?Sync from the holidays API</button>#s', $html);
        $this->assertDoesNotMatchRegularExpression('#<button[^>]*\sdisabled[\s>=][^>]*>Sync from the holidays API#', $html);
    }

    public function test_only_the_admin_can_open_it(): void
    {
        foreach ([User::factory()->create(), User::factory()->instructor()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.holidays.index'))->assertForbidden();
        }
    }

    public function test_the_sidebar_has_a_public_holidays_link(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/holidays'), '#').'"\s+aria-current="page"[^>]*>.*?data-nav-label>Public holidays<#s', $this->page()->getContent());
    }

    private function page(array $query = [])
    {
        return $this->actingAs(User::where('role', Role::Admin)->sole())->get(route('admin.holidays.index', $query));
    }
}
