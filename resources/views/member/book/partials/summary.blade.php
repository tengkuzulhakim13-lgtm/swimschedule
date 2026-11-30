{{-- Booking summary (Figma S4): swimmer, package, each chosen class (the last is the final test), total for the package. --}}
<x-card title="Booking summary" data-summary>
    <dl class="divide-y divide-border text-sm">
        <div class="flex justify-between gap-4 pb-3">
            <dt class="text-muted">Swimmer</dt>
            <dd class="font-medium text-ink">{{ $swimmer->full_name }}</dd>
        </div>
        <div class="flex justify-between gap-4 py-3">
            <dt class="text-muted">Package</dt>
            <dd class="text-right font-medium text-ink">{{ $package->name }} <span class="block text-xs font-normal text-muted">{{ $package->total_classes }} classes, difficulty {{ $package->skillLevel->name }}</span></dd>
        </div>
        @foreach ($chosen as $session)
            @php($holiday = $holidays[$session->session_date->toDateString()] ?? null)
            <div class="flex justify-between gap-4 py-3" data-chosen-class="{{ $session->id }}">
                <dt class="text-muted">Class {{ $loop->iteration }}</dt>
                <dd class="text-right font-medium text-ink">
                    {{ App\Services\Member\SessionSelection::label($session) }}
                    @if ($loop->last)
                        <span class="ml-1 rounded-full bg-primary-soft px-2 py-0.5 text-xs font-semibold text-primary" data-final-test>Final test</span>
                    @endif
                    <span class="block text-xs font-normal text-muted">{{ $session->pool->name }} with {{ $session->instructor->full_name }}</span>
                    @if ($holiday)
                        <span class="block text-xs font-normal text-warning" data-holiday>Public holiday: {{ $holiday }}</span>
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>

    @unless ($allChosen)
        <p class="mt-1 text-xs text-muted" data-book-later>{{ $chosen->count() }} of {{ $package->total_classes }} classes chosen. Book the rest later from My schedule; the last class by date is the final test.</p>
    @endunless

    <div class="mt-4 flex items-center justify-between border-t border-border pt-4">
        <span class="font-semibold text-ink">Total for the package</span>
        <span class="text-xl font-bold text-primary" data-total>RM {{ number_format((float) $package->fee, 2) }}</span>
    </div>
</x-card>
