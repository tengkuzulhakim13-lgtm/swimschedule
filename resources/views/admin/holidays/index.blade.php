{{-- Public holidays (Admin11): stored Selangor holidays for one year, read from the table only. Sync (J7) posts to the holidays API sync; the result shows in the flash. --}}
<x-layouts::app title="Public holidays" subtitle="Malaysia public holidays for Selangor, as stored for the calendars">
    <x-slot:actions>
        <form method="POST" action="{{ route('admin.holidays.sync') }}" data-holiday-sync>
            @csrf
            <x-button variant="secondary" title="Get this year's and next year's holidays from the holidays API">Sync from the holidays API</x-button>
        </form>
    </x-slot>

    <nav aria-label="Year" class="flex flex-wrap gap-3" data-years>
        @foreach ($years as $chip)
            <x-chip :href="route('admin.holidays.index', ['year' => $chip])" :active="$chip === $year">{{ $chip }}</x-chip>
        @endforeach
    </nav>

    <x-card :title="'Holidays in '.$year" :padded="false">
        <x-table :headers="['Date', 'Day', 'Holiday', 'Note']" :empty-message="'No holidays stored for '.$year.'.'">
            @foreach ($holidays as $holiday)
                <tr data-holiday="{{ $holiday->holiday_date->toDateString() }}">
                    <x-table.cell class="whitespace-nowrap">{{ $holiday->holiday_date->format('j M Y') }}</x-table.cell>
                    <x-table.cell muted>{{ $holiday->holiday_date->format('l') }}</x-table.cell>
                    <x-table.cell>{{ $holiday->name }}</x-table.cell>
                    <x-table.cell>
                        @if ($holiday->is_subject_to_change)
                            <x-badge status="pending" label="Date subject to change" />
                        @endif
                    </x-table.cell>
                </tr>
            @endforeach
        </x-table>
    </x-card>

    <p class="text-xs text-muted">This page shows the stored list only. Sessions on these dates show a holiday warning.</p>
</x-layouts::app>
