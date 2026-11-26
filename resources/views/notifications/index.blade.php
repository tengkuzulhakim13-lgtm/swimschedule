{{-- Notifications and announcements (Figma 09), for every role: own notifications and the announcements for this audience. --}}
<x-layouts::app title="Notifications and announcements" subtitle="Booking updates, reminders and club announcements">
    <x-slot:actions>
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <x-button variant="secondary" :disabled="$unreadCount === 0">Mark all as read</x-button>
        </form>
    </x-slot>

    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_400px]">
        <x-card title="Notifications" :padded="false" data-notifications>
            <x-slot:actions>
                <span class="text-xs font-medium text-muted" data-unread-count>{{ $unreadCount }} unread</span>
            </x-slot>

            @if ($notifications->isEmpty())
                <p class="border-t border-border px-5 py-6 text-sm text-muted">You have no notifications yet.</p>
            @else
                <ul>
                    @foreach ($notifications as $notification)
                        <x-notification-item :notification="$notification" />
                    @endforeach
                </ul>
            @endif
        </x-card>

        <x-card title="Announcements" data-announcements>
            <div class="space-y-3">
                @forelse ($announcements as $announcement)
                    <x-announcement-card :announcement="$announcement" />
                @empty
                    <p class="text-sm text-muted">There are no announcements right now.</p>
                @endforelse
            </div>
        </x-card>
    </div>
</x-layouts::app>
