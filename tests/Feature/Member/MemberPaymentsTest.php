<?php

namespace Tests\Feature\Member;

use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Swimmer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H9: the Payments page shows only the member's own payments, and the totals match them. */
class MemberPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
    }

    public function test_the_totals_match_the_members_own_payments(): void
    {
        $this->payment(PaymentStatus::Paid, '100.00');
        $this->payment(PaymentStatus::Paid, '120.50', swimmer: Swimmer::factory()->for($this->me)->create());
        $this->payment(PaymentStatus::PayLater, '150.00');
        $this->payment(PaymentStatus::Unpaid, '80.00');
        $this->payment(PaymentStatus::PendingVerification, '60.00');
        $this->payment(PaymentStatus::Unpaid, '999.00', enrolmentStatus: EnrolmentStatus::Cancelled); // listed, not outstanding
        $theirs = $this->payment(PaymentStatus::Unpaid, '777.00', swimmer: Swimmer::factory()->create());

        $html = $this->actingAs($this->me->user)->get(route('member.payments'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#data-stat="paid".*?RM 220\.50.*?2 payments#s', $html);
        $this->assertMatchesRegularExpression('#data-stat="outstanding".*?RM 290\.00.*?3 packages not paid yet#s', $html);
        $this->assertMatchesRegularExpression('#data-stat="pay-later".*?>\s*1\s*<.*?RM 150\.00#s', $html);
        $this->assertSame(6, substr_count($html, 'data-payment='));
        $this->assertStringNotContainsString('data-payment="'.$theirs->id.'"', $html);
        $this->assertStringNotContainsString('777.00', $html);
    }

    public function test_each_status_shows_its_badge_note_and_action(): void
    {
        $paid = $this->payment(PaymentStatus::Paid, '100.00');
        $pending = $this->payment(PaymentStatus::PendingVerification, '100.00');
        $later = $this->payment(PaymentStatus::PayLater, '100.00');
        $rejected = $this->payment(PaymentStatus::Unpaid, '100.00');
        $rejected->forceFill(['admin_note' => 'The amount does not match.'])->save();

        $html = $this->actingAs($this->me->user)->get(route('member.payments'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#data-payment="'.$paid->id.'".*?SS-'.sprintf('%06d', $paid->id).'.*?Paid.*?data-receipt#s', $html);
        $this->assertMatchesRegularExpression('#data-payment="'.$pending->id.'".*?Waiting for check.*?Waiting for the club#s', $html);
        $this->assertMatchesRegularExpression('#data-payment="'.$later->id.'".*?Pay later.*?data-pay[^>]*>\s*Pay now#s', $html);
        $this->assertMatchesRegularExpression('#data-payment="'.$rejected->id.'".*?Proof not accepted: The amount does not match\..*?data-pay[^>]*>\s*Upload again#s', $html);
    }

    public function test_a_receipt_is_only_for_an_own_paid_payment(): void
    {
        $paid = $this->payment(PaymentStatus::Paid, '100.00');
        $paid->forceFill(['paid_at' => '2026-11-20 10:00:00', 'method' => 'bank_transfer'])->save();
        $unpaid = $this->payment(PaymentStatus::Unpaid, '100.00');
        $theirs = $this->payment(PaymentStatus::Paid, '100.00', swimmer: Swimmer::factory()->create());

        $this->actingAs($this->me->user)->get(route('member.payments.receipt', $paid))->assertOk()
            ->assertSee($paid->reference())->assertSee('20 Nov 2026')->assertSee('Nur Aina')->assertSee('RM 100.00')->assertSee('Print or save as PDF');
        $this->get(route('member.payments.receipt', $unpaid))->assertForbidden();
        $this->get(route('member.payments.receipt', $theirs))->assertForbidden();
    }

    private function payment(PaymentStatus $status, string $amount, ?Swimmer $swimmer = null, EnrolmentStatus $enrolmentStatus = EnrolmentStatus::Active): Payment
    {
        $enrolment = Enrolment::factory()->create(['swimmer_id' => ($swimmer ?? $this->aina)->id, 'package_id' => Package::factory()->create()->id]);
        $enrolment->forceFill(['status' => $enrolmentStatus])->save();
        $payment = Payment::factory()->create(['enrolment_id' => $enrolment->id, 'amount' => $amount]);
        $payment->forceFill(['status' => $status, 'admin_note' => null])->save();

        return $payment;
    }
}
