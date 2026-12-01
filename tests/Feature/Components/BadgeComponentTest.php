<?php

namespace Tests\Feature\Components;

use App\Enums\BadgeStatus;
use App\Enums\BadgeTone;
use Illuminate\View\ViewException;
use Tests\TestCase;

class BadgeComponentTest extends TestCase
{
    /** The statuses required by implementation plan step B6, plus "Waiting for check" for a proof the admin has not checked yet (UX pass). */
    private const REQUIRED_LABELS = [
        'Confirmed', 'Pending', 'Paid', 'Unpaid', 'Pay later', 'Full', 'Waitlist', 'Cancelled',
        'Present', 'Absent', 'Active', 'Inactive', 'Approved', 'Rejected', 'Conflict', 'Waiting for check',
    ];

    public function test_every_required_status_exists(): void
    {
        $labels = array_map(fn (BadgeStatus $status) => $status->label(), BadgeStatus::cases());

        $this->assertEqualsCanonicalizing(self::REQUIRED_LABELS, $labels);
    }

    public function test_every_status_renders_with_a_colour(): void
    {
        foreach (BadgeStatus::cases() as $status) {
            $classes = $status->tone()->classes();
            $html = (string) $this->blade('<x-badge :status="$status" />', ['status' => $status]);

            $this->assertMatchesRegularExpression('/^bg-\w+-soft text-\w+$/', $classes, "{$status->label()} has no colour.");
            $this->assertStringContainsString($classes, $html, "{$status->label()} badge is missing its colour.");
            $this->assertStringContainsString($status->label(), $html);
        }
    }

    public function test_status_can_be_given_as_a_string(): void
    {
        $html = (string) $this->blade('<x-badge status="pay_later" />');

        $this->assertStringContainsString('Pay later', $html);
        $this->assertStringContainsString('bg-warning-soft text-warning', $html);
    }

    public function test_colours_match_the_figma_screens(): void
    {
        $this->assertSame(BadgeTone::Success, BadgeStatus::Confirmed->tone());
        $this->assertSame(BadgeTone::Warning, BadgeStatus::PayLater->tone());
        $this->assertSame(BadgeTone::Warning, BadgeStatus::Full->tone());
        $this->assertSame(BadgeTone::Danger, BadgeStatus::Inactive->tone());
        $this->assertSame(BadgeTone::Danger, BadgeStatus::Conflict->tone());
    }

    public function test_an_unknown_status_is_rejected(): void
    {
        $this->expectException(ViewException::class);

        $this->blade('<x-badge status="sparkly" />');
    }
}
