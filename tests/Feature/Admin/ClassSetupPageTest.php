<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F7: the class setup page lists the seeded skill levels, pools and packages. */
class ClassSetupPageTest extends TestCase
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

    public function test_three_cards_list_the_seeded_rows(): void
    {
        $html = $this->page()->assertOk()->getContent();

        $this->assertSame(['Beginner', 'Intermediate', 'Advanced'], $this->titles($html, 'skill-levels'));
        $this->assertSame(['Pool A', 'Pool B', 'Pool C'], $this->titles($html, 'pools'));
        $this->assertCount(3, $this->titles($html, 'packages'));
    }

    public function test_each_package_shows_its_fee_number_of_classes_and_difficulty(): void
    {
        $html = $this->card($this->page()->getContent(), 'packages');

        $this->assertStringContainsString('Learn to Swim (Beginner)', $html);
        $this->assertStringContainsString('RM 150.00 · 10 classes · Beginner', $html);
    }

    public function test_pools_show_their_lanes(): void
    {
        $this->assertStringContainsString('6 lanes', $this->card($this->page()->getContent(), 'pools'));
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/class-setup'), '#').'"\s+aria-current="page"#', $this->page()->getContent());
    }

    private function page()
    {
        return $this->actingAs(User::where('role', Role::Admin)->sole())->get(route('admin.class-setup'));
    }

    private function card(string $html, string $name): string
    {
        preg_match('#data-setup="'.$name.'".*?</section>#s', $html, $card);

        return $card[0];
    }

    /** @return list<string> */
    private function titles(string $html, string $card): array
    {
        preg_match_all('#<p class="text-sm text-ink">([^<]+)</p>#', $this->card($html, $card), $titles);

        return array_map('html_entity_decode', $titles[1]);
    }
}
