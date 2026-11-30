{{-- H11: active packages that can still book classes, each with "Book more classes" (opens the choose-sessions step for it; no new payment). --}}
@if ($openEnrolments->isNotEmpty())
    <x-card title="Packages with classes left" data-no-print data-open-enrolments>
        <ul class="divide-y divide-border">
            @foreach ($openEnrolments as $enrolment)
                @php($total = $enrolment->package->total_classes)
                <li class="flex flex-wrap items-center justify-between gap-3 py-3 first:pt-0 last:pb-0" data-enrolment="{{ $enrolment->id }}">
                    <div class="text-sm">
                        <p class="font-medium text-ink">{{ $enrolment->swimmer->full_name }} - {{ $enrolment->package->name }}</p>
                        <p class="text-muted">{{ $total - $enrolment->classes_left }} of {{ $total }} classes booked, {{ $enrolment->classes_left }} left</p>
                    </div>
                    <form method="POST" action="{{ route('member.enrolments.book-more', $enrolment) }}">
                        @csrf
                        <x-button variant="secondary" data-book-more>Book more classes</x-button>
                    </form>
                </li>
            @endforeach
        </ul>
    </x-card>
@endif
