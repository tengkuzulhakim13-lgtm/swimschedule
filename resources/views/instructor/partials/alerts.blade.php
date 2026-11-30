{{-- Alerts (the instructor's own newest notifications) and the newest announcements for instructors (Figma I1). --}}
<x-card title="Alerts and announcements" data-alerts>
    <ul class="divide-y divide-border">
        @foreach ($alerts as $alert)
            <li class="py-3" data-alert>
                <p class="text-sm font-medium text-ink">{{ $alert->data['title'] ?? 'Notification' }}</p>
                <p class="mt-0.5 text-xs text-muted">{{ $alert->data['message'] ?? '' }}</p>
            </li>
        @endforeach
        @foreach ($announcements as $announcement)
            <li class="py-3" data-announcement>
                <p class="text-sm font-medium text-ink">Announcement: {{ $announcement->title }}</p>
                <p class="mt-0.5 text-xs text-muted">{{ Str::limit($announcement->message, 90) }}</p>
            </li>
        @endforeach
        @if ($alerts->isEmpty() && $announcements->isEmpty())
            <li class="py-3 text-sm text-muted" data-empty-state>Nothing new.</li>
        @endif
    </ul>
    <a href="{{ route('notifications.index') }}" class="mt-3 inline-block text-sm font-medium text-primary hover:underline">All notifications and announcements</a>
</x-card>
