<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** E1: the profile shows whether Telegram is linked and offers Link Telegram when it is not. */
class ProfileTelegramTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_a_linked_account_shows_linked_and_no_link_action(): void
    {
        $user = $this->member(linked: true);

        $html = $this->actingAs($user)->get(route('profile.show'))->getContent();

        $this->assertStringContainsString('Linked', $html);
        $this->assertStringNotContainsString('action="'.route('profile.telegram').'"', $html, 'no Link Telegram form (Unlink has its own route)');
    }

    public function test_an_unlinked_account_can_ask_for_a_telegram_link(): void
    {
        config(['services.telegram.bot_username' => 'SwimScheduleBot']);
        $user = $this->member(linked: false);

        $this->actingAs($user)->get(route('profile.show'))
            ->assertSee('Not linked')
            ->assertSee(route('profile.telegram'));

        $this->post(route('profile.telegram'))->assertRedirect(route('profile.show'))->assertSessionHas('telegram_link');
        $this->assertSame(1, $user->telegramLinkTokens()->count());

        $this->get(route('profile.show'))->assertSee('https://t.me/SwimScheduleBot?start=', false);
    }

    public function test_without_a_bot_the_user_is_told_linking_is_not_available(): void
    {
        config(['services.telegram.bot_username' => null]);
        $user = $this->member(linked: false);

        $this->actingAs($user)->post(route('profile.telegram'))->assertSessionHas('telegram_error');
        $this->assertSame(0, $user->telegramLinkTokens()->count());
    }

    public function test_a_linked_account_gets_no_new_token(): void
    {
        config(['services.telegram.bot_username' => 'SwimScheduleBot']);
        $user = $this->member(linked: true);

        $this->actingAs($user)->post(route('profile.telegram'))->assertSessionMissing('telegram_link');
        $this->assertSame(0, $user->telegramLinkTokens()->count());
    }

    private function member(bool $linked): User
    {
        $user = ($linked ? User::factory()->telegramLinked() : User::factory())->create();
        $user->member()->create(['full_name' => 'Aisha Rahman']);

        return $user;
    }
}
