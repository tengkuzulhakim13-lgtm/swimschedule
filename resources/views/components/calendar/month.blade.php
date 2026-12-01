<div {{ $attributes }}>
    <x-calendar.header :title="$first->format('F Y')" :prev-href="$prevHref" :next-href="$nextHref" />

    <div class="mt-5 overflow-x-auto">
        <table class="w-full table-fixed border-separate border-spacing-1 sm:min-w-140 sm:border-spacing-2">
            <thead>
                <tr>
                    @foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $dayName)
                        <th scope="col" class="pb-1 text-xs font-medium text-muted">{{ $dayName }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($weeks as $week)
                    <tr>
                        @foreach ($week as $day)
                            @if ($day)
                                <td
                                    data-date="{{ $day['date']->toDateString() }}"
                                    @if ($day['holiday']) data-holiday="{{ $day['holiday'] }}" @endif
                                    @if ($day['selected']) aria-current="date" @endif
                                    @class([
                                        'h-14 rounded-control border p-1 align-top text-sm sm:h-18 sm:p-2',
                                        'border-2 border-primary bg-primary-soft' => $day['selected'],
                                        'border-border bg-card' => ! $day['selected'],
                                    ])
                                >
                                    @if ($linkFor($day['date']))
                                        <a href="{{ $linkFor($day['date']) }}" class="font-medium text-ink hover:text-primary hover:underline" aria-label="{{ $day['date']->format('l j F Y') }}">{{ $day['date']->day }}</a>
                                    @else
                                        <span class="font-medium text-ink">{{ $day['date']->day }}</span>
                                    @endif
                                    <div class="mt-1 flex flex-wrap gap-1 sm:block sm:space-y-1">
                                        @if ($day['holiday'])
                                            <x-calendar.holiday-label :name="$day['holiday']" />
                                        @endif
                                        @foreach ($day['slots'] as $slot)
                                            <span aria-hidden="true" class="inline-block size-2 rounded-full bg-success sm:hidden"></span><span class="sr-only rounded bg-success-soft px-1.5 py-0.5 text-[11px] leading-4 font-semibold text-success sm:not-sr-only sm:inline-block">{{ $slot }}</span>
                                        @endforeach
                                    </div>
                                </td>
                            @else
                                <td aria-hidden="true"></td>
                            @endif
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    {{-- Phones show dots in the days, so the key and the month's holiday names are listed here. --}}
    @php
        $monthHolidays = collect($weeks)->flatten(1)->filter(fn ($day) => $day && $day['holiday']);
    @endphp
    <div class="mt-3 space-y-1.5 text-xs text-muted sm:hidden" data-calendar-key>
        <p class="flex flex-wrap gap-x-4 gap-y-1">
            <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-2 rounded-full bg-success"></span>Time slot</span>
            <span class="inline-flex items-center gap-1.5"><span aria-hidden="true" class="size-2 rounded-full bg-warning"></span>Public holiday</span>
        </p>
        @foreach ($monthHolidays as $day)
            <p aria-hidden="true"><span class="font-medium text-ink">{{ $day['date']->format('j M') }}</span> · {{ $day['holiday'] }}</p>
        @endforeach
    </div>
</div>
