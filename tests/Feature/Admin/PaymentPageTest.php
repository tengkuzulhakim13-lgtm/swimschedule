<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** F13: payments page numbers, status chips (with Pending for proofs to check) and search. */
class PaymentPageTest extends TestCase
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

    public function test_the_totals_equal_the_sums_of_the_seeded_payments(): void
    {
        $sum = fn ($query) => number_format((float) $query->sum('amount'), 2);
        $paidThisMonth = DB::table('payments')->where('status', 'paid')->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $outstanding = DB::table('payments')->whereIn('status', ['unpaid', 'pay_later', 'pending_verification']);
        $payLater = DB::table('payments')->where('status', 'pay_later');
        $waiting = DB::table('payments')->where('status', 'pending_verification');

        $html = $this->page()->assertOk()->getContent();

        $this->assertCard($html, 'Received this month', 'RM '.$sum(clone $paidThisMonth), (clone $paidThisMonth)->count().' paid');
        $this->assertCard($html, 'Outstanding', 'RM '.$sum(clone $outstanding), (clone $outstanding)->count().' not paid yet');
        $this->assertCard($html, 'Pay later', (string) (clone $payLater)->count(), 'RM '.$sum(clone $payLater));
        $this->assertCard($html, 'Waiting for check', (string) (clone $waiting)->count(), 'RM '.$sum(clone $waiting));
        $this->assertGreaterThan(0, (clone $outstanding)->count());
    }

    public function test_status_chips_filter_the_table_and_pending_shows_proofs_waiting_for_a_check(): void
    {
        foreach (PaymentStatus::cases() as $status) {
            $html = $this->page(['status' => $status->value])->getContent();

            $this->assertEqualsCanonicalizing(Payment::where('status', $status)->pluck('id')->all(), $this->rowIds($html), "Chip {$status->value}.");
        }

        $this->assertMatchesRegularExpression('#href="[^"]*status=pending_verification"[^>]*>Waiting for check \(\d+\)</a>#', $this->page()->getContent());
        $this->page(['status' => 'refunded'])->assertSessionHasErrors('status');
    }

    public function test_search_by_reference_swimmer_or_member(): void
    {
        $payment = Payment::with('enrolment.swimmer.member')->first();

        $this->assertSame([$payment->id], $this->rowIds($this->page(['search' => $payment->reference()])->getContent()));
        $this->assertContains($payment->id, $this->rowIds($this->page(['search' => $payment->enrolment->swimmer->full_name])->getContent()));
        $this->assertContains($payment->id, $this->rowIds($this->page(['search' => $payment->enrolment->swimmer->member->full_name])->getContent()));
        $this->assertSame([], $this->rowIds($this->page(['search' => 'Nobody Here'])->getContent()));
    }

    public function test_a_row_shows_reference_member_swimmer_package_amount_and_status(): void
    {
        $payment = Payment::with('enrolment.swimmer.member', 'enrolment.package')->where('status', PaymentStatus::PendingVerification)->first();

        preg_match('#data-payment="'.$payment->id.'".*?</tr>#s', $this->page()->getContent(), $row);

        $this->assertStringContainsString('SS-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT), $row[0]);
        foreach ([$payment->enrolment->swimmer->full_name, $payment->enrolment->swimmer->member->full_name, $payment->enrolment->package->name, 'RM '.$payment->amount, 'Waiting for check'] as $text) {
            $this->assertStringContainsString(e($text), $row[0]);
        }
    }

    public function test_the_sidebar_item_is_a_link_now(): void
    {
        $this->assertMatchesRegularExpression('#<a\s+href="'.preg_quote(url('admin/payments'), '#').'"\s+aria-current="page"#', $this->page()->getContent());
    }

    private function assertCard(string $html, string $label, string $value, string $caption): void
    {
        $this->assertMatchesRegularExpression(
            '#>'.preg_quote($label, '#').'</p>\s*<p[^>]*>'.preg_quote($value, '#').'</p>\s*<p[^>]*>'.preg_quote($caption, '#').'#',
            $html,
            "Card {$label} should show {$value} / {$caption}.",
        );
    }

    /** @return list<int> */
    private function rowIds(string $html): array
    {
        preg_match_all('#data-payment="(\d+)"#', $html, $ids);

        return array_map('intval', $ids[1]);
    }

    private function page(array $query = [])
    {
        return $this->actingAs(User::where('role', Role::Admin)->sole())->get(route('admin.payments.index', $query));
    }
}
