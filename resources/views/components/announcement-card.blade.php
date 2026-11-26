{{--
    Announcement card (Figma 09): <x-announcement-card :announcement="$announcement" />
    Shows the event date when there is one, otherwise the date it was posted.
--}}
@props(['announcement'])

<article {{ $attributes->class('rounded-control bg-page px-4 py-3.5') }} data-announcement>
    <h3 class="text-sm font-semibold text-ink">{{ $announcement->title }}</h3>
    <p class="mt-1.5 text-sm whitespace-pre-line text-muted">{{ $announcement->message }}</p>
    <p class="mt-1.5 text-xs font-medium text-primary">
        @if ($announcement->event_date)
            Event date: {{ $announcement->event_date->format('j M Y') }}
        @else
            Posted {{ $announcement->created_at->format('j M Y') }}
        @endif
    </p>
</article>
