{{-- Package progress: per enrolment, classes attended of the package's classes, and the final test (the last class) with its result. --}}
<x-card title="Package progress" data-packages>
    @forelse ($progress['packages'] as $item)
        @php
            ['enrolment' => $enrolment, 'total' => $total, 'attended' => $attended, 'booked' => $booked, 'finalTest' => $test] = $item;
            $result = $test?->test_result;
        @endphp
        <div @class(['space-y-2', 'mt-5 border-t border-border pt-5' => ! $loop->first]) data-enrolment="{{ $enrolment->id }}">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <p class="font-semibold text-ink">{{ $enrolment->package->name }}
                    <x-badge :status="$enrolment->status->value === 'completed' ? 'approved' : 'active'" :label="ucfirst($enrolment->status->value)" class="ml-1" />
                </p>
                <p class="text-sm text-ink" data-attended>{{ $attended }} of {{ $total }} classes attended</p>
            </div>
            <div class="h-2 overflow-hidden rounded-full bg-border" role="img" aria-label="{{ $attended }} of {{ $total }} classes attended">
                <div class="h-full rounded-full bg-accent" style="width: {{ $total ? min(100, round($attended / $total * 100)) : 0 }}%"></div>
            </div>
            <p class="text-xs text-muted" data-final-test>
                @if ($test)
                    Final test: class {{ $booked }} on {{ $test->classSession->session_date->format('D j M Y') }}
                    @if ($booked < $total) (the last class booked so far; {{ $total - $booked }} more to book) @endif
                    - <span class="font-semibold {{ $result?->value === 'passed' ? 'text-success' : ($result ? 'text-danger' : 'text-ink') }}" data-test-result>{{ $result ? ($result->value === 'passed' ? 'Passed' : 'Not passed') : 'Not taken yet' }}</span>
                @else
                    Final test: the last of the {{ $total }} classes, once they are booked.
                @endif
            </p>
            @if ($enrolment->certificate)
                <a href="{{ route('member.certificates.show', $enrolment->certificate) }}" class="inline-block text-sm font-semibold text-primary hover:underline" data-certificate-link>View certificate {{ $enrolment->certificate->number() }}</a>
            @endif
        </div>
    @empty
        <x-empty-state message="No packages yet.">
            <x-button variant="secondary" :href="route('member.book.package', ['swimmer' => $swimmer->id])">Book a class</x-button>
        </x-empty-state>
    @endforelse
</x-card>
