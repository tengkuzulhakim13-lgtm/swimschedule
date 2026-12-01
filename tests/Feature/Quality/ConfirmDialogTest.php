<?php

namespace Tests\Feature\Quality;

use App\Enums\PaymentStatus;
use App\Models\Admin;
use App\Models\Announcement;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\Certification;
use App\Models\ClassSession;
use App\Models\Instructor;
use App\Models\LeaveRequest;
use App\Models\Payment;
use App\Models\RescheduleRequest;
use App\Models\User;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * I4: every destructive action (delete, cancel, reject, deactivate) is sent only from the shared
 * <x-confirm-action> dialog, never straight from a button or through the browser's confirm().
 */
class ConfirmDialogTest extends TestCase
{
    use RefreshDatabase;

    private const DESTRUCTIVE = '#/(cancel|reject|deactivate|unlink)$#';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-12-01 09:00:00');
    }

    public function test_no_view_or_script_uses_the_browser_confirm_or_inline_handlers(): void
    {
        foreach ([resource_path('views'), resource_path('js')] as $dir) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $source = file_get_contents($file->getPathname());
                $this->assertDoesNotMatchRegularExpression('/\bconfirm\s*\(|\bonclick=|\bonsubmit=/i', $source, $file->getPathname());
            }
        }
    }

    public function test_every_admin_destructive_action_asks_first(): void
    {
        $admin = Admin::factory()->create()->user;
        $pending = User::factory()->pending()->create();
        $pending->member()->create(['full_name' => 'New Member']);
        User::factory()->create()->member()->create(['full_name' => 'Active Member']);
        Booking::factory()->create();
        RescheduleRequest::factory()->create();
        ClassSession::factory()->create(['session_date' => '2026-12-05']);
        Announcement::factory()->create();
        $certification = Certification::factory()->create();
        $payment = $this->paymentWaitingForCheck();

        $this->assertConfirmed($admin, route('admin.users.index'), 3);
        $this->assertConfirmed($admin, route('admin.bookings.index'), 1);
        $this->assertConfirmed($admin, route('admin.bookings.index', ['tab' => 'reschedule']), 1);
        $this->assertConfirmed($admin, route('admin.sessions.index'), 1);
        $this->assertConfirmed($admin, route('admin.announcements.index'), 1);
        $this->assertConfirmed($admin, route('admin.instructors.index', ['instructor' => $certification->instructor_id]), 1);
        $this->assertConfirmed($admin, route('admin.payments.edit', $payment), 1);
    }

    public function test_every_instructor_destructive_action_asks_first(): void
    {
        $instructor = Instructor::factory()->create();
        Availability::factory()->for($instructor)->create(['available_date' => '2026-12-03']);
        LeaveRequest::factory()->for($instructor)->create(['start_date' => '2026-12-10', 'end_date' => '2026-12-11']);

        $this->assertConfirmed($instructor->user, route('instructor.availability.index', ['date' => '2026-12-03']), 1);
        $this->assertConfirmed($instructor->user, route('instructor.leave.index'), 1);
    }

    public function test_cancelling_a_booking_asks_first(): void
    {
        $session = ClassSession::factory()->create(['session_date' => '2026-12-05']);
        $booking = Booking::factory()->create(['class_session_id' => $session->id]);

        $this->assertConfirmed($booking->swimmer->member->user, route('member.bookings.cancel', $booking), 1);
    }

    public function test_unlinking_telegram_asks_first_for_every_role(): void
    {
        $users = [
            Admin::factory()->create()->user,
            Instructor::factory()->create()->user,
            User::factory()->create(),
        ];

        foreach ($users as $user) {
            $user->forceFill(['telegram_chat_id' => '55'.$user->id, 'telegram_linked_at' => now()])->save();
            $this->assertConfirmed($user, route('profile.show'), 1);
        }
    }

    public function test_the_dialog_is_accessible_and_its_cancel_button_sends_nothing(): void
    {
        $html = $this->blade('<x-confirm-action action="/x" label="Delete" title="Delete it?">Gone for good.</x-confirm-action>');

        $html->assertSee('x-data="confirmDialog"', false)
            ->assertSee('role="alertdialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('x-on:keydown.escape.window="close()"', false)
            ->assertSee('x-on:keydown.tab="trap($event)"', false)
            ->assertSee('aria-haspopup="dialog"', false);
        $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*x-ref="cancel"/', (string) $html);
        $this->assertMatchesRegularExpression('/<button[^>]*type="button"[^>]*x-on:click="show\(\)"/', (string) $html);
    }

    /** Every form that cancels, rejects, deactivates or deletes may only be submitted from inside a dialog. */
    private function assertConfirmed(User $user, string $url, int $atLeast): void
    {
        $html = $this->actingAs($user)->get($url)->assertOk()->getContent();
        $dom = new DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new DOMXPath($dom);
        $found = 0;

        foreach ($xpath->query('//form') as $form) {
            $delete = $xpath->query('.//input[@name="_method" and @value="DELETE"]', $form)->length > 0;
            if (! $delete && ! preg_match(self::DESTRUCTIVE, parse_url($form->getAttribute('action'), PHP_URL_PATH) ?? '')) {
                continue;
            }

            $found++;
            $submits = $xpath->query('.//button[not(@type) or @type="submit"]', $form);
            $this->assertGreaterThan(0, $submits->length, "{$url}: a destructive form has no submit button.");

            foreach ($submits as $button) {
                $this->assertTrue($this->insideDialog($button), "{$url}: \"".trim($button->textContent).'" sends a destructive form without the confirmation dialog.');
            }
        }

        $this->assertGreaterThanOrEqual($atLeast, $found, "{$url}: expected {$atLeast} destructive form(s).");
    }

    private function insideDialog(DOMElement $node): bool
    {
        for ($parent = $node->parentNode; $parent instanceof DOMElement; $parent = $parent->parentNode) {
            if ($parent->hasAttribute('data-confirm-dialog')) {
                return true;
            }
        }

        return false;
    }

    private function paymentWaitingForCheck(): Payment
    {
        Storage::fake('local');
        $payment = Payment::factory()->create();
        Storage::disk('local')->put('payment-proofs/proof.png', 'PNGDATA');
        $payment->forceFill(['status' => PaymentStatus::PendingVerification, 'proof_path' => 'payment-proofs/proof.png', 'proof_uploaded_at' => now()])->save();

        return $payment;
    }
}
