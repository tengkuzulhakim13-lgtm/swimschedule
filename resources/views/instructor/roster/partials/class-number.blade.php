{{-- "Class N of M" and, on the enrolment's last class, a Final test tag (and its result once given). --}}
<span class="text-sm text-ink" data-class-number>Class {{ $row['number'] }} of {{ $row['total'] }}</span>
@if ($row['final'])
    <span class="ml-1 inline-flex items-center rounded-full bg-primary-soft px-2 py-0.5 text-xs font-semibold text-primary" data-final-test>Final test</span>
    @if ($booking->test_result)
        <x-badge :status="$booking->test_result === App\Enums\TestResult::Passed ? 'approved' : 'rejected'" :label="$booking->test_result === App\Enums\TestResult::Passed ? 'Passed' : 'Not passed'" class="ml-1" />
    @endif
@endif
