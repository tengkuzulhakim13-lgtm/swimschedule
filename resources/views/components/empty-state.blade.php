{{--
    Empty list message with an optional next-step button (I3), for lists that are not an <x-table>:
    <x-empty-state message="No swimmers yet."> <x-button href="...">Add swimmer</x-button> </x-empty-state>
--}}
@props(['message'])

<div {{ $attributes->class('py-4 text-center') }} data-empty-state>
    <p class="text-sm text-muted">{{ $message }}</p>
    @if ($slot->isNotEmpty())
        <div class="mt-4 flex flex-wrap justify-center gap-3">{{ $slot }}</div>
    @endif
</div>
