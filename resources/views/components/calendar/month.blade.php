<div {{ $attributes }}>
    <x-calendar.header :title="$first->format('F Y')" :prev-href="$prevHref" :next-href="$nextHref" />

    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-140 table-fixed border-separate border-spacing-2">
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
                                        'h-18 rounded-control border p-2 align-top text-sm',
                                        'border-2 border-primary bg-primary-soft' => $day['selected'],
                                        'border-border bg-card' => ! $day['selected'],
                                    ])
                                >
                                    @if ($linkFor($day['date']))
                                        <a href="{{ $linkFor($day['date']) }}" class="font-medium text-ink hover:text-primary hover:underline" aria-label="{{ $day['date']->format('l j F Y') }}">{{ $day['date']->day }}</a>
                                    @else
                                        <span class="font-medium text-ink">{{ $day['date']->day }}</span>
                                    @endif
                                    <div class="mt-1 space-y-1">
                                        @if ($day['holiday'])
                                            <x-calendar.holiday-label :name="$day['holiday']" />
                                        @endif
                                        @foreach ($day['slots'] as $slot)
                                            <span class="inline-block rounded bg-success-soft px-1.5 py-0.5 text-[11px] leading-4 font-semibold text-success">{{ $slot }}</span>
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
</div>
