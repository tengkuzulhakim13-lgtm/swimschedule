<?php

namespace Tests\Feature\Layouts;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class WizardLayoutTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_step_two_marks_step_one_done_and_step_three_upcoming(): void
    {
        $this->assertSame(
            ['Select package' => 'done', 'Choose sessions' => 'active', 'Payment' => 'upcoming'],
            $this->stepStates((string) $this->blade('<x-layouts::wizard :step="2" title="Choose your sessions">Body</x-layouts::wizard>')),
        );
    }

    public function test_first_and_last_steps(): void
    {
        $first = (string) $this->blade('<x-step-indicator :steps="[\'A\', \'B\', \'C\']" :current="1" />');
        $last = (string) $this->blade('<x-step-indicator :steps="[\'A\', \'B\', \'C\']" :current="3" />');

        $this->assertSame(['A' => 'active', 'B' => 'upcoming', 'C' => 'upcoming'], $this->stepStates($first));
        $this->assertSame(['A' => 'done', 'B' => 'done', 'C' => 'active'], $this->stepStates($last));
        $this->assertSame(1, substr_count($last, 'aria-current="step"'));
    }

    public function test_wizard_has_top_bar_heading_and_content(): void
    {
        Route::get('user/book/package', fn () => ''); // the booking page is built in Phase H
        $html = (string) $this->blade(
            '<x-layouts::wizard :step="1" title="Select a package" subtitle="Pick one" user-name="Aina" current-path="user/book/package"><p>Packages</p></x-layouts::wizard>'
        );

        preg_match_all('#<nav aria-label="Main".*?</nav>#s', $html, $nav);
        preg_match_all('#data-nav-label>([^<]*)<#', $nav[0][0], $links);
        $this->assertSame(['Dashboard', 'Book a class', 'My schedule', 'Payments'], $links[1]);
        $this->assertMatchesRegularExpression('#aria-current="page"[^>]*><span data-nav-label>Book a class</span></a>#', $html);
        $this->assertMatchesRegularExpression('#<a href="'.preg_quote(route('profile.show'), '#').'"[^>]*>.*?Profile of Aina#s', $html);
        $this->assertMatchesRegularExpression('#<main.*Booking steps.*<h1[^>]*>Select a package</h1>.*Pick one.*<p>Packages</p>.*</main>#s', $html);
        $this->assertStringNotContainsString('<aside', $html);
    }

    public function test_wizard_preview_is_local_only(): void
    {
        $this->app['env'] = 'local';
        $this->get(route('styleguide.wizard', ['step' => 3]))->assertOk()->assertSee('Continue to payment');

        $this->app['env'] = 'production';
        $this->get(route('styleguide.wizard'))->assertNotFound();
    }

    /** @return array<string, string> step label => state */
    private function stepStates(string $html): array
    {
        preg_match_all('#<li data-state="(\w+)".*?</span>\s*<span[^>]*>\s*([^<]+?)\s*<span#s', $html, $m);

        return array_combine($m[2], $m[1]);
    }
}
