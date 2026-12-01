{{--
    Empty list message with an optional next-step button (I3), for lists that are not an <x-table>:
    <x-empty-state message="No swimmers yet." icon="swimmer"> <x-button href="...">Add swimmer</x-button> </x-empty-state>
    icon is optional (default "inbox"); title="..." adds a short bold line above the message.
--}}
@props(['message', 'icon' => 'inbox', 'title' => null])

<div {{ $attributes->class('py-6 text-center') }} data-empty-state>
    <span class="mx-auto inline-flex size-11 items-center justify-center rounded-full bg-primary-soft text-primary">
        <x-icon :name="$icon" class="size-5.5" />
    </span>
    @if ($title)
        <p class="mt-3 text-sm font-semibold text-ink">{{ $title }}</p>
    @endif
    <p @class(['text-sm text-muted', 'mt-1' => $title, 'mt-3' => ! $title])>{{ $message }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
    @endif
</div>
