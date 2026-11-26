<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** D8: Log out is a POST in every sidebar, the top bar and the status pages; afterwards dashboards need login again. */
class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_logging_out_ends_the_session_and_the_dashboard_then_needs_login(): void
    {
        $user = User::factory()->telegramLinked()->create();
        $user->member()->create(['full_name' => 'Test Parent']);
        $this->actingAs($user)->get(route('member.dashboard'))->assertOk();
        $tokenBefore = session()->token();

        $this->post(route('logout'))
            ->assertRedirect(route('login'))
            ->assertSessionHas('status', 'You have logged out.');

        $this->assertGuest();
        $this->assertNotSame($tokenBefore, session()->token(), 'The CSRF token must be regenerated.');
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('member.dashboard'))->assertRedirect(route('login'));
    }

    public function test_logout_is_only_a_post(): void
    {
        $this->actingAs(User::factory()->create())->get('/logout')->assertMethodNotAllowed();
    }

    public function test_guests_cannot_log_out(): void
    {
        $this->post(route('logout'))->assertRedirect(route('login'));
    }

    public function test_every_sidebar_and_the_top_bar_have_a_log_out_form(): void
    {
        foreach (['admin', 'instructor', 'member'] as $role) {
            $html = (string) $this->blade('<x-role-sidebar :role="$role" />', ['role' => $role]);
            $this->assertLogoutForm($html, "the {$role} sidebar");
        }

        $this->assertLogoutForm((string) $this->blade('<x-wizard-topbar user-name="Aina" />'), 'the top bar');
    }

    public function test_pending_and_inactive_status_pages_offer_log_out(): void
    {
        $pending = User::factory()->pending()->create();

        $this->assertLogoutForm($this->actingAs($pending)->get(route('account.pending'))->getContent(), 'the waiting page');

        $inactive = User::factory()->create();
        $inactive->forceFill(['status' => 'inactive'])->save();
        $this->assertLogoutForm($this->actingAs($inactive)->get(route('account.inactive'))->getContent(), 'the inactive page');
    }

    private function assertLogoutForm(string $html, string $where): void
    {
        $this->assertMatchesRegularExpression(
            '#<form method="POST" action="'.preg_quote(route('logout'), '#').'">\s*<input type="hidden" name="_token"[^>]*>.*?Log out.*?</form>#s',
            $html,
            "Log out (POST with CSRF) is missing from {$where}.",
        );
    }
}
