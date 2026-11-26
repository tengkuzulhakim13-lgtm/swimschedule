<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;
use App\Services\Messaging\DevInbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F14: record or edit a payment, view a proof through the protected route, mark paid or reject. */
class PaymentRecordTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    public function test_saving_updates_the_status_shown_in_the_table(): void
    {
        $payment = $this->payment(PaymentStatus::Unpaid);

        $this->asAdmin()->get(route('admin.payments.edit', $payment))->assertOk()->assertSee('Record payment');
        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '150.00', 'method' => 'cash', 'status' => 'paid', 'paid_on' => today()->toDateString()])
            ->assertRedirect(route('admin.payments.index'));

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame('cash', $payment->method);
        $this->assertSame(today()->toDateString(), $payment->paid_at->toDateString());
        $this->assertMatchesRegularExpression('#data-payment="'.$payment->id.'".*?>\s*Paid\s*<#s', $this->asAdmin()->get(route('admin.payments.index'))->getContent());
        $this->assertSame('Payment received', $this->owner($payment)->notifications()->sole()->data['title']);

        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '150.00', 'method' => null, 'status' => 'pay_later']);
        $this->assertSame(PaymentStatus::PayLater, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
    }

    public function test_record_validation(): void
    {
        $payment = $this->payment(PaymentStatus::Unpaid);

        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '-5', 'status' => 'unpaid'])->assertSessionHasErrors('amount');
        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '150', 'status' => 'paid'])
            ->assertSessionHasErrors(['paid_on' => 'Enter the date the payment was received.']);
        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '150', 'status' => 'paid', 'paid_on' => today()->addDay()->toDateString()])->assertSessionHasErrors('paid_on');
        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '150', 'status' => 'pending_verification'])->assertSessionHasErrors('status');
        $this->asAdmin()->put(route('admin.payments.update', $payment), ['amount' => '150', 'status' => 'unpaid', 'method' => 'card'])->assertSessionHasErrors('method');

        $this->assertSame(PaymentStatus::Unpaid, $payment->fresh()->status);
    }

    public function test_mark_as_paid_sets_paid_and_the_paid_time_and_tells_the_member(): void
    {
        Log::spy();
        $this->freezeTime();
        $payment = $this->payment(PaymentStatus::PendingVerification, proof: true, linked: true);

        $this->asAdmin()->post(route('admin.payments.mark-paid', $payment))->assertRedirect(route('admin.payments.index'));

        $payment->refresh();
        $this->assertSame(PaymentStatus::Paid, $payment->status);
        $this->assertSame(now()->toDateTimeString(), $payment->paid_at->toDateTimeString());
        $this->assertSame('Payment received', $this->owner($payment)->notifications()->sole()->data['title']);
        $this->assertStringContainsString($payment->reference(), app(DevInbox::class)->messages()[0]['text']);
        Log::shouldNotHaveReceived('info');
    }

    public function test_reject_sets_unpaid_keeps_the_note_and_tells_the_member(): void
    {
        $payment = $this->payment(PaymentStatus::PendingVerification, proof: true);

        $this->asAdmin()->post(route('admin.payments.reject', $payment), ['admin_note' => ''])->assertSessionHasErrors('admin_note');
        $this->asAdmin()->post(route('admin.payments.reject', $payment), ['admin_note' => 'The amount is RM 100, not RM 150'])
            ->assertRedirect(route('admin.payments.index'));

        $payment->refresh();
        $this->assertSame(PaymentStatus::Unpaid, $payment->status);
        $this->assertSame('The amount is RM 100, not RM 150', $payment->admin_note);
        $this->assertNull($payment->paid_at);
        $this->assertStringContainsString('The amount is RM 100, not RM 150', $this->owner($payment)->notifications()->sole()->data['message']);
    }

    public function test_only_a_waiting_proof_can_be_marked_paid_or_rejected(): void
    {
        $payment = $this->payment(PaymentStatus::Unpaid);

        $this->asAdmin()->post(route('admin.payments.mark-paid', $payment))->assertForbidden();
        $this->asAdmin()->post(route('admin.payments.reject', $payment), ['admin_note' => 'x'])->assertForbidden();
        $this->assertSame(PaymentStatus::Unpaid, $payment->fresh()->status);
    }

    public function test_only_the_admin_can_do_these(): void
    {
        $payment = $this->payment(PaymentStatus::PendingVerification, proof: true);
        $owner = $this->owner($payment);

        foreach ([$owner, User::factory()->instructor()->create()] as $user) {
            $this->actingAs($user)->post(route('admin.payments.mark-paid', $payment))->assertForbidden();
            $this->actingAs($user)->post(route('admin.payments.reject', $payment), ['admin_note' => 'x'])->assertForbidden();
            $this->actingAs($user)->put(route('admin.payments.update', $payment), ['amount' => '0', 'status' => 'paid', 'paid_on' => today()->toDateString()])->assertForbidden();
            $this->actingAs($user)->get(route('admin.payments.proof', $payment))->assertForbidden();
        }

        $this->assertSame(PaymentStatus::PendingVerification, $payment->fresh()->status);
    }

    public function test_the_admin_opens_the_proof_through_the_protected_route(): void
    {
        $payment = $this->payment(PaymentStatus::PendingVerification, proof: true);

        $response = $this->asAdmin()->get(route('admin.payments.proof', $payment))->assertOk();
        $this->assertSame('PNGDATA', $response->streamedContent());
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));

        $html = $this->asAdmin()->get(route('admin.payments.edit', $payment))->getContent();
        $this->assertStringContainsString('src="'.route('admin.payments.proof', $payment).'"', $html);
        $this->assertStringNotContainsString($payment->proof_path, $html);
    }

    public function test_the_proof_file_cannot_be_reached_by_a_direct_url(): void
    {
        $payment = $this->payment(PaymentStatus::PendingVerification, proof: true);

        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertNull(app('router')->getRoutes()->getByName('storage.local'));
        foreach (['/storage/'.$payment->proof_path, '/'.$payment->proof_path, '/private/'.$payment->proof_path] as $url) {
            $this->asAdmin()->get($url)->assertNotFound();
        }
        $this->assertFileDoesNotExist(public_path($payment->proof_path));
    }

    public function test_the_table_links_each_payment_with_the_right_label(): void
    {
        $waiting = $this->payment(PaymentStatus::PendingVerification, proof: true);
        $unpaid = $this->payment(PaymentStatus::Unpaid);

        $html = $this->asAdmin()->get(route('admin.payments.index'))->getContent();

        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('admin.payments.edit', $waiting), '#').'"[^>]*>\s*Check proof#', $html);
        $this->assertMatchesRegularExpression('#href="'.preg_quote(route('admin.payments.edit', $unpaid), '#').'"[^>]*>\s*Record#', $html);
    }

    private function payment(PaymentStatus $status, bool $proof = false, bool $linked = false): Payment
    {
        $payment = Payment::factory()->create(['amount' => '150.00']);
        $payment->forceFill(['status' => $status, 'paid_at' => null])->save();

        if ($proof) {
            Storage::disk('local')->put('payment-proofs/'.$payment->id.'abc.png', 'PNGDATA');
            $payment->forceFill(['proof_path' => 'payment-proofs/'.$payment->id.'abc.png', 'proof_uploaded_at' => now()])->save();
        }

        if ($linked) {
            $this->owner($payment)->forceFill(['telegram_chat_id' => '888', 'telegram_linked_at' => now()])->save();
        }

        return $payment->fresh();
    }

    private function owner(Payment $payment): User
    {
        return $payment->enrolment->swimmer->member->user;
    }

    private function asAdmin(): static
    {
        return $this->actingAs(User::where('role', Role::Admin)->first() ?? User::factory()->admin()->create());
    }
}
