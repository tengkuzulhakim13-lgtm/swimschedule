<?php

namespace Tests\Feature\Profile;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** E1: change password needs the current password, follows the sign-up rule and keeps the user signed in. */
class ProfilePasswordTest extends TestCase
{
    use RefreshDatabase;

    private const NEW_PASSWORD = 'NewSwim#2026';

    public function test_the_password_changes_with_the_current_password_and_the_session_is_renewed(): void
    {
        $user = $this->member();
        $oldRememberToken = $user->remember_token;
        $this->actingAs($user)->get('/'); // start a session
        $oldSessionId = session()->getId();

        $this->put(route('profile.password'), $this->form())
            ->assertRedirect(route('profile.show'))
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->password));
        $this->assertNotSame($oldRememberToken, $user->remember_token);
        $this->assertNotSame($oldSessionId, session()->getId());
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_current_password_is_refused(): void
    {
        $user = $this->member();

        $this->actingAs($user)->put(route('profile.password'), $this->form(['current_password' => 'not-my-password']))
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public function test_the_current_password_is_required(): void
    {
        $user = $this->member();

        $this->actingAs($user)->put(route('profile.password'), $this->form(['current_password' => '']))
            ->assertSessionHasErrors('current_password');
    }

    public function test_a_weak_or_unconfirmed_new_password_is_refused(): void
    {
        $user = $this->member();

        foreach (['short1!', 'alllowercase1!', 'NoNumbers!!', 'NoSymbols123'] as $weak) {
            $this->actingAs($user)->put(route('profile.password'), $this->form(['password' => $weak, 'password_confirmation' => $weak]))
                ->assertSessionHasErrors('password');
        }

        $this->actingAs($user)->put(route('profile.password'), $this->form(['password_confirmation' => 'Different#2026']))
            ->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    /** @param  array<string, string>  $overrides */
    private function form(array $overrides = []): array
    {
        return [...['current_password' => 'password', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD], ...$overrides];
    }

    private function member(): User
    {
        $user = User::factory()->telegramLinked()->create();
        $user->member()->create(['full_name' => 'Aisha Rahman']);

        return $user;
    }
}
