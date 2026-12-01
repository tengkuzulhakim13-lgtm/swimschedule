<?php

namespace Tests\Feature\Telegram;

use App\Enums\AttendanceStatus;
use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Booking;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Swimmer;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** J8: proof uploaded (to the admin), paid, rejected and certificate ready (to the member) on Telegram, once each. */
class PaymentMessagesTest extends TestCase
{
    use RefreshDatabase;

    private const ADMIN_CHAT = '7001';

    private const MEMBER_CHAT = '7002';

    private const SECRETS = ['Maybank', '5123 4567 8901', 'SwimSchedule Club Account', 'payment-proofs', 'slip', '.jpg', '.png', '.pdf'];

    private User $admin;

    private Member $member;

    private Payment $payment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-09 12:00:00');
        Storage::fake('local');
        config(['services.telegram.bot_token' => '000000:test-token-not-real', 'services.telegram.sender' => 'telegram']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true, 'result' => []])]);

        PaymentSetting::create(['account_name' => 'SwimSchedule Club Account', 'bank_name' => 'Maybank', 'account_number' => '5123 4567 8901', 'qr_image_path' => 'payment-qr/qr.png']);
        $this->admin = User::factory()->admin()->create(['telegram_chat_id' => self::ADMIN_CHAT, 'telegram_linked_at' => now()]);
        $this->member = Member::factory()->create(['user_id' => User::factory()->create(['telegram_chat_id' => self::MEMBER_CHAT, 'telegram_linked_at' => now()])->id]);
        $this->payment = $this->payment(PaymentStatus::Unpaid);
    }

    public function test_a_proof_upload_sends_one_message_to_the_admin(): void
    {
        $this->upload()->assertRedirect(route('member.payments.pay', $this->payment));

        $this->assertSame([self::ADMIN_CHAT], $this->chats());
        $this->assertStringContainsString('Proof uploaded for '.$this->payment->reference(), $this->texts()->first());
        $this->assertSame(1, $this->admin->notifications()->count(), 'still in the app too');
    }

    public function test_an_unlinked_admin_gets_no_telegram_message_and_the_upload_still_works(): void
    {
        $this->admin->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();

        $this->upload()->assertRedirect(route('member.payments.pay', $this->payment));

        Http::assertNothingSent();
        $this->assertSame(PaymentStatus::PendingVerification, $this->payment->fresh()->status);
        $this->assertSame(1, $this->admin->notifications()->count());
    }

    public function test_mark_paid_sends_one_message_to_the_member_even_when_repeated(): void
    {
        $this->pending();

        $this->actingAs($this->admin)->post(route('admin.payments.mark-paid', $this->payment))->assertRedirect(route('admin.payments.index'));
        $this->post(route('admin.payments.mark-paid', $this->payment))->assertForbidden(); // a repeat after it is paid
        app(PaymentService::class)->markPaid($this->payment); // a retry with a stale copy

        $this->assertSame([self::MEMBER_CHAT], $this->chats());
        $this->assertStringContainsString('is recorded as paid. Reference '.$this->payment->reference(), $this->texts()->first());
    }

    public function test_a_rejected_proof_sends_one_message_with_the_note(): void
    {
        $this->pending();
        $stale = Payment::find($this->payment->id);

        $this->actingAs($this->admin)->post(route('admin.payments.reject', $this->payment), ['admin_note' => 'The amount does not match the package.'])
            ->assertRedirect(route('admin.payments.index'));
        app(PaymentService::class)->reject($stale, 'Second click.'); // a double click with the old copy

        $this->assertSame([self::MEMBER_CHAT], $this->chats());
        $this->assertStringContainsString('was not accepted: The amount does not match the package.', $this->texts()->first());
        $this->assertSame('The amount does not match the package.', $this->payment->fresh()->admin_note);
    }

    public function test_a_ready_certificate_sends_one_message_to_the_member(): void
    {
        [$instructor, $test] = $this->finalTestReadyToPass();

        $this->actingAs($instructor->user)->post(route('instructor.test-result.store', $test), ['result' => 'passed'])->assertSessionHas('status');
        $this->post(route('instructor.test-result.store', $test), ['result' => 'passed']); // a repeat is refused

        $this->assertSame([self::MEMBER_CHAT], $this->chats());
        $this->assertStringContainsString('passed the', $this->texts()->first());
    }

    public function test_an_unlinked_member_gets_no_message_and_nothing_fails(): void
    {
        $this->member->user->forceFill(['telegram_chat_id' => null, 'telegram_linked_at' => null])->save();
        $this->pending();
        $other = $this->payment(PaymentStatus::PendingVerification);
        [$instructor, $test] = $this->finalTestReadyToPass();

        $this->actingAs($this->admin)->post(route('admin.payments.mark-paid', $this->payment))->assertRedirect(route('admin.payments.index'));
        $this->post(route('admin.payments.reject', $other), ['admin_note' => 'Unreadable photo.'])->assertRedirect(route('admin.payments.index'));
        $this->actingAs($instructor->user)->post(route('instructor.test-result.store', $test), ['result' => 'passed'])->assertSessionHas('status');

        Http::assertNothingSent();
        $this->assertSame(3, $this->member->user->notifications()->count(), 'the in-app notices are still there');
    }

    public function test_a_failed_telegram_send_does_not_break_the_page(): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => false, 'error_code' => 403], 403)]);
        $this->pending();

        $this->actingAs($this->admin)->post(route('admin.payments.mark-paid', $this->payment))->assertRedirect(route('admin.payments.index'));

        $this->assertSame(PaymentStatus::Paid, $this->payment->fresh()->status);
    }

    public function test_no_message_carries_bank_details_or_file_names(): void
    {
        $this->upload();
        $this->actingAs($this->admin)->post(route('admin.payments.reject', $this->payment), ['admin_note' => 'Please send a clearer photo.']);
        $this->actingAs($this->member->user)->post(route('member.payments.proof', $this->payment), ['proof' => UploadedFile::fake()->image('second-slip.png')]);
        $this->actingAs($this->admin)->post(route('admin.payments.mark-paid', $this->payment));
        [$instructor, $test] = $this->finalTestReadyToPass();
        $this->actingAs($instructor->user)->post(route('instructor.test-result.store', $test), ['result' => 'passed']);

        $this->assertCount(5, $this->texts(), 'upload, reject, upload again, paid, certificate');
        foreach ($this->texts() as $text) {
            foreach (self::SECRETS as $secret) {
                $this->assertStringNotContainsStringIgnoringCase($secret, $text);
            }
        }
    }

    private function upload()
    {
        return $this->actingAs($this->member->user)
            ->post(route('member.payments.proof', $this->payment), ['proof' => UploadedFile::fake()->image('my-bank-slip-5123.jpg')]);
    }

    private function pending(): void
    {
        $this->payment->forceFill(['status' => PaymentStatus::PendingVerification, 'proof_path' => 'payment-proofs/x.png'])->save();
    }

    private function payment(PaymentStatus $status): Payment
    {
        $swimmer = Swimmer::factory()->for($this->member)->create(['full_name' => 'Nur Aina']);
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => Package::factory()->create()->id]);
        $payment = Payment::factory()->create(['enrolment_id' => $enrolment->id, 'amount' => '150.00']);
        $payment->forceFill(['status' => $status, 'proof_path' => null, 'admin_note' => null])->save();

        return $payment;
    }

    /** An active one-class enrolment of the member's swimmer whose class (the final test) is marked Present. */
    private function finalTestReadyToPass(): array
    {
        $instructor = Instructor::factory()->create();
        $swimmer = Swimmer::factory()->for($this->member)->create();
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $swimmer->id]);
        $enrolment->forceFill(['status' => EnrolmentStatus::Active])->save();
        $enrolment->package->update(['total_classes' => 1]);
        $test = Booking::factory()->create([
            'enrolment_id' => $enrolment->id,
            'swimmer_id' => $swimmer->id,
            'class_session_id' => ClassSession::factory()->for($instructor)->create(['session_date' => today()->toDateString(), 'start_time' => '10:00:00', 'end_time' => '11:00:00'])->id,
        ]);
        $test->forceFill(['attendance_status' => AttendanceStatus::Present])->save();

        return [$instructor, $test];
    }

    /** @return list<string> */
    private function chats(): array
    {
        return collect(Http::recorded())->map(fn (array $pair) => (string) $pair[0]['chat_id'])->all();
    }

    private function texts(): Collection
    {
        return collect(Http::recorded())->map(fn (array $pair) => $pair[0]['text']);
    }
}
