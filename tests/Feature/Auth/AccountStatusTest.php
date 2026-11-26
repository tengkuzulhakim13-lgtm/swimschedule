<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** D4: pending and inactive accounts cannot reach any dashboard and see their own status page. */
class AccountStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();

        // Stand-in for every future dashboard route: same middleware as the real ones.
        Route::middleware(['web', 'auth', 'active'])->get('/test-dashboard', fn () => 'dashboard content');
    }

    public function test_a_pending_account_sees_waiting_for_approval_instead_of_any_dashboard(): void
    {
        $user = User::factory()->pending()->telegramLinked()->create();

        foreach (['/dashboard', '/test-dashboard'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('account.pending'));
        }

        $this->actingAs($user)->get(route('account.pending'))
            ->assertOk()
            ->assertSee('Waiting for approval')
            ->assertSee($user->username)
            ->assertDontSee('dashboard content');
    }

    public function test_an_inactive_account_sees_the_inactive_page_instead_of_any_dashboard(): void
    {
        $user = User::factory()->telegramLinked()->create();
        $user->forceFill(['status' => 'inactive'])->save();

        foreach (['/dashboard', '/test-dashboard'] as $url) {
            $this->actingAs($user)->get($url)->assertRedirect(route('account.inactive'));
        }

        $this->actingAs($user)->get(route('account.inactive'))
            ->assertOk()
            ->assertSee('Your account is inactive');
    }

    public function test_an_active_account_reaches_the_dashboard(): void
    {
        $user = User::factory()->telegramLinked()->create();
        $user->member()->create(['full_name' => 'Test Parent']);

        $this->actingAs($user)->get('/test-dashboard')->assertOk()->assertSee('dashboard content');
        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('member.dashboard'));
        $this->actingAs($user)->get(route('member.dashboard'))->assertOk();
    }

    public function test_each_status_page_shows_only_for_its_own_status(): void
    {
        $active = User::factory()->create();
        $pending = User::factory()->pending()->create();

        $this->actingAs($active)->get(route('account.pending'))->assertRedirect(route('dashboard'));
        $this->actingAs($active)->get(route('account.inactive'))->assertRedirect(route('dashboard'));
        $this->actingAs($pending)->get(route('account.inactive'))->assertRedirect(route('account.pending'));
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (['/dashboard', '/test-dashboard', '/account/pending', '/account/inactive'] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_a_signed_in_account_is_sent_away_from_the_guest_pages(): void
    {
        $this->actingAs(User::factory()->create())->get(route('login'))->assertRedirect(route('dashboard'));
    }
}
