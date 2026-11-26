{{--
    A table action that asks first (destructive actions), using a small Alpine dialog:
    <x-confirm-action :action="route('admin.users.destroy', $user)" method="DELETE" label="Delete"
        title="Delete Aisha Rahman?" confirm="Delete account">This cannot be undone.</x-confirm-action>
    The form is only sent from the dialog's confirm button.
--}}
@props(['action', 'method' => 'POST', 'label', 'title', 'confirm' => null, 'variant' => 'danger'])

@php
    $dialogId = 'confirm-'.Str::random(8);
@endphp

<div x-data="{ open: false }" {{ $attributes->class('inline') }}>
    <x-table.action type="button" :variant="$variant" x-on:click="open = true" aria-haspopup="dialog">{{ $label }}</x-table.action>

    <div
        x-cloak
        x-show="open"
        x-on:keydown.escape.window="open = false"
        class="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4"
        role="dialog"
        aria-modal="true"
        aria-labelledby="{{ $dialogId }}-title"
        data-confirm-dialog
    >
        <div class="w-full max-w-md rounded-card bg-card p-6 text-left whitespace-normal shadow-lg" x-on:click.outside="open = false">
            <h2 id="{{ $dialogId }}-title" class="text-lg font-semibold text-ink">{{ $title }}</h2>
            <p class="mt-2 text-sm text-muted">{{ $slot }}</p>

            <form method="POST" action="{{ $action }}" class="mt-6 flex justify-end gap-3">
                @csrf
                @method($method)
                <x-button variant="secondary" type="button" x-on:click="open = false">Cancel</x-button>
                <x-button :variant="$variant === 'danger' ? 'danger' : 'primary'">{{ $confirm ?? $label }}</x-button>
            </form>
        </div>
    </div>
</div>
