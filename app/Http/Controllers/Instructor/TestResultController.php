<?php

namespace App\Http\Controllers\Instructor;

use App\Exceptions\TestResultRefused;
use App\Http\Requests\Instructor\TestResultRequest;
use App\Models\Booking;
use App\Services\CertificateService;
use Illuminate\Http\RedirectResponse;

/** POST /instructor/bookings/{booking}/test-result: Pass (certificate) or Not passed on a final test class. */
class TestResultController extends InstructorPageController
{
    public function __invoke(TestResultRequest $request, Booking $booking, CertificateService $certificates): RedirectResponse
    {
        $back = redirect()->route('instructor.roster', ['session' => $booking->class_session_id]);

        try {
            if ($request->validated('result') === 'passed') {
                $certificate = $certificates->pass($booking, $request->user());

                return $back->with('status', __(':name passed. Certificate :number was issued and the member has been told.', ['name' => $certificate->swimmer_name, 'number' => $certificate->number()]));
            }

            $certificates->notPassed($booking);
        } catch (TestResultRefused $refused) {
            return $back->with('error', $refused->getMessage());
        }

        return $back->with('status', __('Not passed was recorded. The enrolment stays open.'));
    }
}
