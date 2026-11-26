{{--
    One row of the notifications list (Figma 09): <x-notification-item :notification="$notification" />
    Unread rows have a blue dot; the data holds "title" and "message".
--}}
@props(['notification'])

@php
    $unread = $notification->read_at === null;
@endphp

<li {{ $attributes->class('flex gap-3 border-t border-border px-5 py-4') }} @if ($unread) data-unread @endif>
    <span aria-hidden="true" @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-primary' => $unread, 'bg-border' => ! $unread])></span>

    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-baseline justify-between gap-x-4">
            <p @class(['text-sm text-ink', 'font-semibold' => $unread, 'font-medium' => ! $unread])>
                {{ $notification->data['title'] ?? 'Notification' }}
                @if ($unread)
                    <span class="sr-only">(unread)</span>
                @endif
            </p>
            <time datetime="{{ $notification->created_at->toIso8601String() }}" class="text-xs text-muted">{{ $notification->created_at->diffForHumans() }}</time>
        </div>
        @if (filled($notification->data['message'] ?? null))
            <p class="mt-1 text-sm text-muted">{{ $notification->data['message'] }}</p>
        @endif
    </div>
</li>
