<?php

namespace Tests\Feature\Authorization;

use App\Enums\EnrolmentStatus;
use App\Enums\PaymentStatus;
use App\Enums\UserStatus;
use App\Models\Admin;
use App\Models\Announcement;
use App\Models\Availability;
use App\Models\Booking;
use App\Models\Certification;
use App\Models\ClassSession;
use App\Models\Enrolment;
use App\Models\Instructor;
use App\Models\LeaveRequest;
use App\Models\Member;
use App\Models\Package;
use App\Models\Payment;
use App\Models\PaymentSetting;
use App\Models\Pool;
use App\Models\RescheduleRequest;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Models\SwimmerCertificate;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/**
 * I7 fixtures: an "own" side (the member and instructor who act in the test) and an "other" side with the
 * same records, so every route parameter has an owned value and another person's value. Storage must be faked.
 */
final class MatrixWorld
{
    /** @var array<string, User> acting users by role */
    public array $users = [];

    /** @var array{own: array<string, Model>, other: array<string, Model>} */
    public array $records = ['own' => [], 'other' => []];

    /** Which record a route parameter takes, by parameter name; then per route where it differs. */
    private const PARAMS = [
        'announcement' => 'announcement', 'certification' => 'certification', 'package' => 'package', 'pool' => 'pool',
        'skillLevel' => 'skillLevel', 'instructor' => 'instructor', 'rescheduleRequest' => 'reschedule',
        'availability' => 'slot', 'leaveRequest' => 'leave', 'certificate' => 'certificate', 'enrolment' => 'activeEnrolment',
        'swimmer' => 'swimmer', 'session' => 'futureSession', 'booking' => 'futureBooking', 'payment' => 'pendingPayment',
        'user' => 'memberUser', 'waitlistEntry' => 'waitlistEntry',
    ];

    private const ROUTE_PARAMS = [
        'admin.users.approve' => ['user' => 'pendingUser'], 'admin.users.reject' => ['user' => 'pendingUser'],
        'admin.users.activate' => ['user' => 'inactiveUser'], 'admin.users.destroy' => ['user' => 'freshUser'],
        'instructor.test-result.store' => ['booking' => 'todayBooking'], 'instructor.attendance.store' => ['session' => 'todaySession'],
        'member.payments.pay' => ['payment' => 'unpaidPayment'], 'member.payments.proof' => ['payment' => 'unpaidPayment'],
        'member.payments.receipt' => ['payment' => 'paidPayment'],
    ];

    public static function build(): self
    {
        $world = new self;
        $world->users['admin'] = Admin::factory()->create()->user;
        Storage::disk('local')->put('payment-qr/qr.png', 'PNG');
        PaymentSetting::factory()->create(['qr_image_path' => 'payment-qr/qr.png']);

        foreach (['own', 'other'] as $side) {
            $world->records[$side] = $world->side();
        }

        $world->users['instructor'] = $world->records['own']['instructor']->user;
        $world->users['member'] = $world->records['own']['memberUser'];
        $world->users['pending'] = $world->account(UserStatus::Pending);
        $world->users['inactive'] = $world->account(UserStatus::Inactive);
        $world->records['own'] += [
            'pendingUser' => $world->account(UserStatus::Pending), 'inactiveUser' => $world->account(UserStatus::Inactive),
            'freshUser' => $world->account(UserStatus::Active), 'announcement' => Announcement::factory()->create(),
            'pool' => Pool::factory()->create(), 'skillLevel' => SkillLevel::factory()->create(), 'package' => Package::factory()->create(),
        ];

        return $world;
    }

    /** @return array<string, mixed> route parameters for a route, from the "own" or "other" side */
    public function parameters(string $route, array $names, string $side): array
    {
        return collect($names)->mapWithKeys(fn (string $name) => [
            $name => $this->records[$side][self::ROUTE_PARAMS[$route][$name] ?? self::PARAMS[$name] ?? throw new \LogicException("No fixture for {{$name}} on {$route}.")],
        ])->all();
    }

    /** @return array<string, Model> one side: an instructor with classes, a slot and leave; a member with a swimmer, three enrolments and their payments */
    private function side(): array
    {
        $instructor = Instructor::factory()->create();
        $member = Member::factory()->create();
        $swimmer = Swimmer::factory()->for($member)->create();
        $today = ClassSession::factory()->for($instructor)->create(['session_date' => today()->toDateString(), 'start_time' => '07:00:00', 'end_time' => '08:00:00']);
        $future = ClassSession::factory()->for($instructor)->create(['session_date' => today()->addDays(5)->toDateString(), 'start_time' => '16:00:00', 'end_time' => '17:00:00']);

        $active = Enrolment::factory()->create(['swimmer_id' => $swimmer->id]);
        $todayBooking = Booking::factory()->create(['swimmer_id' => $swimmer->id, 'class_session_id' => $today->id, 'enrolment_id' => $active->id]);
        $futureBooking = Booking::factory()->create(['swimmer_id' => $swimmer->id, 'class_session_id' => $future->id, 'enrolment_id' => $active->id]);
        Storage::disk('local')->put("payment-proofs/{$active->id}.png", 'PNG');
        $pending = Payment::factory()->create(['enrolment_id' => $active->id, 'status' => PaymentStatus::PendingVerification, 'proof_path' => "payment-proofs/{$active->id}.png", 'proof_uploaded_at' => now()]);

        $completed = Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'status' => EnrolmentStatus::Completed, 'completed_at' => now()]);
        $paid = Payment::factory()->create(['enrolment_id' => $completed->id, 'status' => PaymentStatus::Paid, 'paid_at' => now()]);
        $unpaid = Payment::factory()->create(['enrolment_id' => Enrolment::factory()->create(['swimmer_id' => $swimmer->id])->id]);

        return [
            'instructor' => $instructor, 'todaySession' => $today, 'futureSession' => $future,
            'slot' => Availability::factory()->for($instructor)->create(['available_date' => today()->addDays(3)->toDateString()]),
            'leave' => LeaveRequest::factory()->for($instructor)->create(['start_date' => today()->addDays(10)->toDateString(), 'end_date' => today()->addDays(11)->toDateString()]),
            'certification' => Certification::factory()->for($instructor)->create(),
            'memberUser' => $member->user, 'swimmer' => $swimmer, 'activeEnrolment' => $active,
            'todayBooking' => $todayBooking, 'futureBooking' => $futureBooking,
            'pendingPayment' => $pending, 'paidPayment' => $paid, 'unpaidPayment' => $unpaid,
            'certificate' => SwimmerCertificate::factory()->create(['enrolment_id' => $completed->id]),
            'reschedule' => RescheduleRequest::factory()->create(['booking_id' => $futureBooking->id]),
            'waitlistEntry' => WaitlistEntry::factory()->create(['swimmer_id' => $swimmer->id, 'class_session_id' => ClassSession::factory()->for($instructor)->create(['session_date' => today()->addDays(6)->toDateString()])->id]),
        ];
    }

    private function account(UserStatus $status): User
    {
        $member = Member::factory()->create();
        $member->user->forceFill(['status' => $status])->save();

        return $member->user;
    }
}
