<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F2: user management list (instructors and members), search, role chips, status badge and pending banner. */
class UserListTest extends TestCase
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

    public function test_it_lists_every_instructor_and_member_with_a_status_badge(): void
    {
        $html = $this->list()->assertOk()->getContent();

        $this->assertSame(['aisha', 'daniel', 'farah', 'hafiz', 'kumar', 'mei', 'priya', 'siti'], $this->listedUsernames($html));
        $this->assertMatchesRegularExpression('#data-user="priya".*?Pending#s', $html);
        $this->assertMatchesRegularExpression('#data-user="farah".*?Active#s', $html);
    }

    public function test_the_admin_account_is_never_listed(): void
    {
        $admin = $this->admin();

        $html = $this->list()->getContent();
        $this->assertNotContains($admin->username, $this->listedUsernames($html));
        $this->assertStringNotContainsString($admin->email, $html);

        $html = $this->list(['search' => $admin->username])->getContent();
        $this->assertSame([], $this->listedUsernames($html));
        $this->assertStringContainsString('No users match this search.', $html);
    }

    public function test_search_by_name_email_or_username(): void
    {
        $this->assertSame(['daniel'], $this->listedUsernames($this->list(['search' => 'Daniel Lim'])->getContent()));
        $this->assertSame(['mei'], $this->listedUsernames($this->list(['search' => 'mei@swimschedule'])->getContent()));
        $this->assertSame(['kumar'], $this->listedUsernames($this->list(['search' => 'kumar'])->getContent()));
        $this->assertSame(['farah'], $this->listedUsernames($this->list(['search' => 'aziz'])->getContent()), 'Member full name "Farah Aziz".');
    }

    public function test_role_chips_filter_the_list(): void
    {
        $this->assertSame(['aisha', 'daniel', 'siti'], $this->listedUsernames($this->list(['role' => 'instructor'])->getContent()));
        $this->assertSame(['farah', 'hafiz', 'kumar', 'mei', 'priya'], $this->listedUsernames($this->list(['role' => 'member'])->getContent()));
        $this->assertSame(['aisha'], $this->listedUsernames($this->list(['role' => 'instructor', 'search' => 'aisha'])->getContent()));
        $this->list(['role' => 'admin'])->assertSessionHasErrors('role');
    }

    public function test_the_banner_shows_the_number_of_pending_registrations(): void
    {
        $this->assertStringContainsString('1 new registration is waiting for approval', $this->list()->getContent());

        User::factory()->pending()->instructor()->create();
        $this->assertStringContainsString('2 new registrations are waiting for approval', $this->list()->getContent());
    }

    public function test_pending_accounts_are_listed_first(): void
    {
        $this->assertSame('priya', $this->listedUsernames($this->list()->getContent(), sorted: false)[0]);
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/users'), '#').'"\s+aria-current="page"#', $this->list()->getContent());
    }

    private function list(array $query = [])
    {
        return $this->actingAs($this->admin())->get(route('admin.users.index', $query));
    }

    /** @return list<string> */
    private function listedUsernames(string $html, bool $sorted = true): array
    {
        preg_match_all('#data-user="([^"]+)"#', $html, $matches);

        return $sorted ? collect($matches[1])->sort()->values()->all() : $matches[1];
    }

    private function admin(): User
    {
        return User::where('role', Role::Admin)->sole();
    }
}
