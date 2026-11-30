<?php

namespace Tests\Feature\Member;

use App\Enums\PaymentStatus;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Swimmer;
use App\Models\User;
use App\Notifications\PaymentProofUploaded;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** H10: pay by bank transfer. Only own payments; proofs are JPG/PNG/PDF up to 2 MB, private, and set Pending. */
class PayByTransferTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Payment $payment;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        Storage::fake('public');
        $this->admin = User::factory()->admin()->create();
        $this->me = Member::factory()->create();
        $this->payment = $this->paymentFor(Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']), PaymentStatus::Unpaid);
        PaymentSetting::create(['account_name' => 'SwimSchedule Club', 'bank_name' => 'Maybank', 'account_number' => '5123 4567 8901', 'qr_image_path' => 'payment-qr/qr.png']);
    }

    public function test_the_page_shows_the_amount_reference_bank_details_and_qr_for_an_own_payment(): void
    {
        $this->actingAs($this->me->user)->get(route('member.payments.pay', $this->payment))->assertOk()
            ->assertSee('RM 150.00')->assertSee(sprintf('SS-%06d', $this->payment->id))
            ->assertSee('SwimSchedule Club')->assertSee('Maybank')->assertSee('5123 4567 8901')
            ->assertSee(route('payment-qr'), false)->assertSee('data-proof-form', false);

        $theirs = $this->paymentFor(Swimmer::factory()->create(), PaymentStatus::Unpaid);
        $this->get(route('member.payments.pay', $theirs))->assertForbidden();
        $this->post(route('member.payments.proof', $theirs), ['proof' => $this->png()])->assertForbidden();
        $this->assertSame(PaymentStatus::Unpaid, $theirs->fresh()->status);
    }

    public function test_a_jpg_png_or_pdf_is_stored_privately_and_sets_the_payment_pending(): void
    {
        Log::spy();
        $files = ['jpg' => UploadedFile::fake()->image('my-bank-slip.jpg'), 'png' => $this->png(), 'pdf' => UploadedFile::fake()->createWithContent('slip.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF")];

        foreach ($files as $extension => $file) {
            $payment = $this->paymentFor($this->payment->enrolment->swimmer, PaymentStatus::PayLater);

            $this->actingAs($this->me->user)->post(route('member.payments.proof', $payment), ['proof' => $file])
                ->assertRedirect(route('member.payments.pay', $payment));

            $payment->refresh();
            $this->assertSame(PaymentStatus::PendingVerification, $payment->status, $extension);
            $this->assertStringStartsWith('payment-proofs/', $payment->proof_path);
            $this->assertStringNotContainsString(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), $payment->proof_path);
            $this->assertSame($extension, pathinfo($payment->proof_path, PATHINFO_EXTENSION));
            Storage::disk('local')->assertExists($payment->proof_path);
            $this->assertNotNull($payment->proof_uploaded_at);
        }

        $this->assertSame([], Storage::disk('public')->allFiles());
        $this->assertSame(3, $this->admin->notifications()->where('type', PaymentProofUploaded::class)->count());
        $this->get(route('member.payments.pay', $payment))->assertSee('data-waiting', false)->assertDontSee('data-proof-form', false);
        Log::shouldNotHaveReceived('info');
    }

    public function test_a_wrong_type_or_a_file_over_2_mb_is_refused(): void
    {
        $refused = [
            [UploadedFile::fake()->createWithContent('notes.txt', 'hello'), 'The proof must be a JPG, PNG or PDF file.'],
            [$this->textNamedPng(), 'The proof must be a JPG, PNG or PDF file.'],
            [UploadedFile::fake()->image('big.png')->size(2049), 'The proof must be 2 MB or smaller.'],
        ];

        foreach ($refused as [$file, $message]) {
            $this->actingAs($this->me->user)->post(route('member.payments.proof', $this->payment), ['proof' => $file])
                ->assertSessionHasErrors(['proof' => $message]);
        }

        $this->assertSame(PaymentStatus::Unpaid, $this->payment->fresh()->status);
        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_a_paid_or_pending_payment_cannot_receive_another_upload(): void
    {
        foreach ([PaymentStatus::Paid, PaymentStatus::PendingVerification] as $status) {
            $payment = $this->paymentFor($this->payment->enrolment->swimmer, $status);

            $this->actingAs($this->me->user)->post(route('member.payments.proof', $payment), ['proof' => $this->png()])->assertForbidden();
            $this->assertSame($status, $payment->fresh()->status);
        }

        $this->assertSame([], Storage::disk('local')->allFiles('payment-proofs'));
    }

    public function test_a_rejected_payment_can_upload_again_and_the_old_proof_is_replaced(): void
    {
        Storage::disk('local')->put('payment-proofs/old-proof.png', 'old');
        $this->payment->forceFill(['proof_path' => 'payment-proofs/old-proof.png', 'admin_note' => 'Amount does not match.'])->save();

        $this->actingAs($this->me->user)->get(route('member.payments.pay', $this->payment))->assertSee('Your last proof was not accepted: Amount does not match.');
        $this->post(route('member.payments.proof', $this->payment), ['proof' => $this->png()])->assertRedirect();

        $payment = $this->payment->fresh();
        $this->assertSame(PaymentStatus::PendingVerification, $payment->status);
        $this->assertNull($payment->admin_note);
        Storage::disk('local')->assertMissing('payment-proofs/old-proof.png');
        Storage::disk('local')->assertExists($payment->proof_path);

        // The admin's F14 proof route streams the new file.
        $this->actingAs($this->admin)->get(route('admin.payments.proof', $payment))->assertOk();
    }

    /** A real upload named .png (and claiming image/png) whose content is text: the server must read the content. */
    private function textNamedPng(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'proof');
        file_put_contents($path, 'this is plain text, not a picture');

        return new UploadedFile($path, 'fake.png', 'image/png', null, true);
    }

    private function png(): UploadedFile
    {
        return UploadedFile::fake()->image('slip.png');
    }

    private function paymentFor(Swimmer $swimmer, PaymentStatus $status): Payment
    {
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => Package::factory()->create()->id]);
        $payment = Payment::factory()->create(['enrolment_id' => $enrolment->id, 'amount' => '150.00']);
        $payment->forceFill(['status' => $status, 'proof_path' => null, 'admin_note' => null])->save();

        return $payment;
    }
}
