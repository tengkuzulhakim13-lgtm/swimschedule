{{-- Bookings (Figma A5): chips choose one of three tables; only the chosen tab's rows are shown. --}}
<x-layouts::app title="Bookings" subtitle="View, edit and cancel bookings; handle reschedule requests and the waitlist">
    @include('admin.bookings.partials.banners')

    <nav aria-label="Booking tables" class="flex flex-wrap gap-3">
        @foreach (['all' => 'All bookings', 'reschedule' => 'Reschedule requests', 'waitlist' => 'Waitlist'] as $key => $label)
            <x-chip :href="route('admin.bookings.index', $key === 'all' ? [] : ['tab' => $key])" :active="$tab === $key" data-tab="{{ $key }}">
                {{ $label }} ({{ $counts[$key] }})
            </x-chip>
        @endforeach
    </nav>

    @include('admin.bookings.partials.'.$tab.'-table')

    {{ $rows->links() }}
</x-layouts::app>
