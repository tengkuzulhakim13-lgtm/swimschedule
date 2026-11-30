<?php

namespace Tests\Feature\Quality;

use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** I2: friendly 403, 404, 419 and 500 pages in the guest or app layout, without exception details. */
class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['app.debug' => false]);

        Route::middleware('web')->group(function () {
            Route::post('/_test/expired', fn () => throw new TokenMismatchException('CSRF token mismatch.'));
            Route::get('/_test/boom', fn () => throw new RuntimeException('Secret failure in D:\\swimschedule\\app\\Secret.php for payment 4242'));
        });
    }

    public function test_a_guest_gets_the_404_page_in_the_guest_layout(): void
    {
        $this->get('/no-such-page')->assertNotFound()
            ->assertSee('data-error-page="404"', false)
            ->assertSee('<title>Page not found · '.config('app.name').'</title>', false)
            ->assertSee('Go to login')
            ->assertSee(route('login'), false)
            ->assertDontSee('Back to dashboard');
    }

    public function test_a_signed_in_user_gets_the_404_page_in_the_app_layout(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user)->get('/no-such-page')->assertNotFound()
            ->assertSee('data-error-page="404"', false)
            ->assertSee('Back to dashboard')
            ->assertSee(route('dashboard'), false)
            ->assertSee('aria-label="Main"', false);
    }

    public function test_a_missing_record_shows_no_model_name_or_id(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user)->get(route('member.certificates.show', 987654))->assertNotFound()
            ->assertSee('Page not found')
            ->assertDontSee('No query results')
            ->assertDontSee('App\\Models', false)
            ->assertDontSee('987654');
    }

    public function test_a_forbidden_page_shows_the_403_page_in_the_app_layout(): void
    {
        $member = Member::factory()->create();

        $this->actingAs($member->user)->get(route('admin.dashboard'))->assertForbidden()
            ->assertSee('data-error-page="403"', false)
            ->assertSee('<title>Access denied · User · '.config('app.name').'</title>', false)
            ->assertSee('Back to dashboard');
    }

    public function test_an_expired_form_shows_the_419_page_with_a_way_back(): void
    {
        $this->post('/_test/expired')->assertStatus(419)
            ->assertSee('data-error-page="419"', false)
            ->assertSee('Page expired')
            ->assertSee(route('login'), false)
            ->assertDontSee('CSRF token mismatch');

        $member = Member::factory()->create();
        $this->actingAs($member->user)->post('/_test/expired')->assertStatus(419)
            ->assertSee('Back to dashboard')
            ->assertSee(route('dashboard'), false);
    }

    public function test_the_500_page_shows_no_exception_details(): void
    {
        foreach ([null, Member::factory()->create()->user] as $user) {
            if ($user) {
                $this->actingAs($user);
            }

            $response = $this->get('/_test/boom')->assertStatus(500)
                ->assertSee('data-error-page="500"', false)
                ->assertSee('Something went wrong');

            foreach (['Secret failure', 'RuntimeException', 'swimschedule\\app', 'Secret.php', '4242', 'Stack trace', 'vendor'] as $leak) {
                $response->assertDontSee($leak, false);
            }
        }
    }
}
