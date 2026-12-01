<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\PaymentSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F17: the one-row payment details, the QR upload and the member preview. */
class PaymentSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        PaymentSetting::create(['account_name' => 'Old Name', 'bank_name' => 'Old Bank', 'account_number' => '000000000000']);
    }

    public function test_only_the_admin_can_open_and_save_it(): void
    {
        $this->asAdmin()->get(route('admin.payment-settings.edit'))->assertOk()->assertSee('value="Old Name"', false);

        foreach ([User::factory()->create(), User::factory()->instructor()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.payment-settings.edit'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.payment-settings.update'), $this->form())->assertForbidden();
        }

        $this->assertSame('Old Name', PaymentSetting::sole()->account_name);
    }

    public function test_saving_updates_the_single_row_and_never_creates_a_second_one(): void
    {
        Log::spy();
        $id = PaymentSetting::sole()->id;

        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form())->assertRedirect(route('admin.payment-settings.edit'));
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['account_number' => '5640-1234 5678']));

        $this->assertSame(1, PaymentSetting::count());
        $setting = PaymentSetting::sole();
        $this->assertSame($id, $setting->id);
        $this->assertSame('SwimSchedule Club', $setting->account_name);
        $this->assertSame('5640-1234 5678', $setting->account_number);
        Log::shouldNotHaveReceived('info');
    }

    public function test_the_first_save_creates_the_row_when_it_is_missing(): void
    {
        PaymentSetting::query()->delete();

        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form());
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form());

        $this->assertSame(1, PaymentSetting::count());
    }

    public function test_the_account_number_rule(): void
    {
        foreach (['12345', 'ABC12345678', str_repeat('1', 31), '------'] as $bad) {
            $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['account_number' => $bad]))->assertSessionHasErrors('account_number');
        }
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['account_name' => '', 'bank_name' => '']))->assertSessionHasErrors(['account_name', 'bank_name']);
    }

    public function test_the_qr_is_stored_privately_under_a_random_name_and_shown_in_the_preview(): void
    {
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->image('duitnow.png', 300, 300)]));

        $path = PaymentSetting::sole()->qr_image_path;
        $this->assertStringStartsWith('payment-qr/', $path);
        $this->assertStringNotContainsString('duitnow', $path);
        Storage::disk('local')->assertExists($path);

        $html = $this->asAdmin()->get(route('admin.payment-settings.edit'))->getContent();
        $this->assertMatchesRegularExpression('#data-preview.*?SS-000123.*?SwimSchedule Club.*?Maybank.*?5640123456.*?<img src="'.preg_quote(route('payment-qr'), '#').'#s', $html);
        $this->assertStringNotContainsString($path, $html);
    }

    public function test_the_qr_rejects_a_wrong_type_and_a_file_over_2_mb(): void
    {
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->create('qr.png', 10, 'text/plain')]))
            ->assertSessionHasErrors(['qr_image' => 'The QR image must be a JPG or PNG picture.']);
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->create('qr.gif', 10, 'image/gif')]))
            ->assertSessionHasErrors('qr_image');
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->image('qr.png')->size(2049)]))
            ->assertSessionHasErrors(['qr_image' => 'The QR image must be 2 MB or smaller.']);

        $this->assertNull(PaymentSetting::sole()->qr_image_path);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_replacing_the_qr_removes_the_old_file(): void
    {
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->image('a.png')]));
        $old = PaymentSetting::sole()->qr_image_path;

        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->image('b.jpg')]));
        $new = PaymentSetting::sole()->qr_image_path;

        $this->assertNotSame($old, $new);
        Storage::disk('local')->assertMissing($old);
        Storage::disk('local')->assertExists($new);

        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form());
        $this->assertSame($new, PaymentSetting::sole()->qr_image_path, 'Saving without a file keeps the QR.');
    }

    public function test_any_signed_in_user_can_open_the_qr_through_the_route_but_guests_cannot(): void
    {
        $this->asAdmin()->put(route('admin.payment-settings.update'), $this->form(['qr_image' => UploadedFile::fake()->image('a.png')]));

        $this->actingAs(User::factory()->create())->get(route('payment-qr'))->assertOk()->assertHeader('Content-Type', 'image/png');
        auth()->logout();
        $this->get(route('payment-qr'))->assertRedirect(route('login'));
        $this->get('/storage/'.PaymentSetting::sole()->qr_image_path)->assertNotFound();
    }

    public function test_the_qr_route_is_404_without_a_qr(): void
    {
        $this->actingAs(User::factory()->create())->get(route('payment-qr'))->assertNotFound();
    }

    public function test_the_sidebar_has_a_payment_details_link(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/payment-settings'), '#').'"\s+aria-current="page"[^>]*>.*?data-nav-label>Payment details<#s', $this->asAdmin()->get(route('admin.payment-settings.edit'))->getContent());
    }

    private function form(array $overrides = []): array
    {
        return [...['account_name' => 'SwimSchedule Club', 'bank_name' => 'Maybank', 'account_number' => '5640123456', 'instructions' => 'Use your payment reference.'], ...$overrides];
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create());
    }
}
