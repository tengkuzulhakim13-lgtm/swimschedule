<?php

namespace Tests\Feature\Database;

use App\Enums\AnnouncementAudience;
use App\Enums\OtpPurpose;
use App\Models\Admin;
use App\Models\Announcement;
use App\Models\LoginOtp;
use App\Models\PaymentSetting;
use App\Models\PublicHoliday;
use App\Models\TelegramLinkToken;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MessagingTablesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_otp_defaults_to_login_purpose_and_zero_attempts(): void
    {
        $user = User::factory()->create();

        DB::table('login_otps')->insert(['user_id' => $user->id, 'code_hash' => 'x', 'expires_at' => now()]);
        $otp = $user->loginOtps()->first();

        $this->assertSame(OtpPurpose::Login, $otp->purpose);
        $this->assertSame(0, $otp->attempts);
        $this->assertNull($otp->consumed_at);
    }

    public function test_reset_codes_share_the_table_and_codes_are_hidden(): void
    {
        $otp = LoginOtp::factory()->reset()->create()->fresh();

        $this->assertSame(OtpPurpose::Reset, $otp->purpose);
        $this->assertArrayNotHasKey('code_hash', $otp->toArray());
        $this->assertArrayNotHasKey('token_hash', TelegramLinkToken::factory()->create()->toArray());
    }

    public function test_an_unknown_otp_purpose_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('login_otps')->insert(['user_id' => $user->id, 'purpose' => 'signup', 'code_hash' => 'x', 'expires_at' => now()]);
    }

    public function test_codes_and_link_tokens_are_deleted_with_their_user(): void
    {
        $user = User::factory()->create();
        LoginOtp::factory()->for($user)->create();
        TelegramLinkToken::factory()->for($user)->create();

        $user->delete();

        $this->assertSame(0, LoginOtp::count());
        $this->assertSame(0, TelegramLinkToken::count());
    }

    public function test_a_link_token_hash_is_unique(): void
    {
        $token = TelegramLinkToken::factory()->create();

        $this->expectException(QueryException::class);

        TelegramLinkToken::factory()->create(['token_hash' => $token->token_hash]);
    }

    public function test_a_holiday_is_unique_by_date_and_name(): void
    {
        PublicHoliday::factory()->create(['holiday_date' => '2026-08-31', 'name' => 'Hari Kebangsaan']);
        PublicHoliday::factory()->create(['holiday_date' => '2026-08-31', 'name' => 'Another holiday']);

        $this->assertSame(2, PublicHoliday::count());
        $this->expectException(QueryException::class);

        PublicHoliday::factory()->create(['holiday_date' => '2026-08-31', 'name' => 'Hari Kebangsaan']);
    }

    public function test_holiday_fields_are_cast(): void
    {
        $holiday = PublicHoliday::factory()->create(['holiday_date' => '2026-05-31', 'is_subject_to_change' => 1])->fresh();

        $this->assertTrue($holiday->is_subject_to_change);
        $this->assertSame('2026-05-31', $holiday->holiday_date->toDateString());
    }

    public function test_announcements_belong_to_the_admin_and_check_the_audience(): void
    {
        $announcement = Announcement::factory()->create(['audience' => AnnouncementAudience::Members])->fresh();

        $this->assertSame(AnnouncementAudience::Members, $announcement->audience);
        $this->assertTrue($announcement->admin->announcements->first()->is($announcement));

        $this->expectException(QueryException::class);

        DB::table('announcements')->insert([
            'admin_id' => Admin::first()->id, 'title' => 'T', 'message' => 'M', 'audience' => 'everyone',
        ]);
    }

    public function test_payment_settings_hold_the_bank_details(): void
    {
        $settings = PaymentSetting::factory()->create(['bank_name' => 'Example Bank'])->fresh();

        $this->assertSame('Example Bank', $settings->bank_name);
        $this->assertNull($settings->qr_image_path);
    }
}
