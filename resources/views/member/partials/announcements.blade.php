{{-- The newest announcements for members (Figma S1). --}}
<x-card title="Announcements" data-announcements>
    <ul class="divide-y divide-border">
        @forelse ($announcements as $announcement)
            <li class="py-3" data-announcement>
                <p class="text-sm font-medium text-ink">{{ $announcement->title }}</p>
                <p class="mt-0.5 text-xs text-muted">
                    {{ $announcement->event_date ? 'Event date: '.$announcement->event_date->format('j M Y') : Str::limit($announcement->message, 90) }}
                </p>
            </li>
        @empty
            <li class="py-3 text-sm text-muted" data-empty-state>No announcements yet.</li>
        @endforelse
    </ul>
    <a href="{{ route('notifications.index') }}" class="mt-3 inline-block text-sm font-medium text-primary hover:underline">All notifications and announcements</a>
</x-card>
