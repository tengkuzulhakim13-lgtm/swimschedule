<div {{ $attributes }}>
    <x-calendar.header :title="$title()" :prev-href="$prevHref" :next-href="$nextHref" />

    <div class="mt-5 overflow-x-auto">
        <table class="w-full min-w-180 table-fixed border-separate border-spacing-2">
            <thead>
                <tr>
                    <th scope="col" class="w-14"><span class="sr-only">Time</span></th>
                    @foreach ($days as $day)
                        <th scope="col" data-date="{{ $day['date']->toDateString() }}" @if ($day['holiday']) data-holiday="{{ $day['holiday'] }}" @endif class="pb-1 text-left align-top text-xs font-semibold text-ink">
                            {{ $day['date']->format('D j') }}
                            @if ($day['holiday'])
                                <x-calendar.holiday-label :name="$day['holiday']" class="mt-1" />
                            @endif
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @foreach ($times as $time)
                    <tr>
                        <th scope="row" class="text-left text-xs font-medium text-muted">{{ $timeLabel($time) }}</th>
                        @foreach ($days as $day)
                            @php($cell = $eventAt($day['date'], $time))
                            <td @if ($cell && $cell['cancelled']) data-cancelled @endif @class([
                                'h-16 rounded-control px-2 py-2 align-top',
                                'bg-primary-soft' => $cell && ! $cell['cancelled'],
                                'border border-dashed border-border bg-page' => $cell && $cell['cancelled'],
                                'border border-border bg-card' => ! $cell,
                            ])>
                                @if ($cell)
                                    <p @class(['truncate text-sm font-semibold', 'text-primary' => ! $cell['cancelled'], 'text-muted line-through' => $cell['cancelled']])>{{ $cell['title'] }}</p>
                                    @if ($cell['subtitle'])
                                        <p class="truncate text-xs text-muted">{{ $cell['subtitle'] }}</p>
                                    @endif
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
