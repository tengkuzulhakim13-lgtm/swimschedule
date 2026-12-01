{{--
    The one confirmation dialog for destructive actions (delete, cancel, reject, deactivate), I4.
    With an action it holds its own form, sent only from the dialog's confirm button:
        <x-confirm-action :action="route('admin.users.destroy', $user)" method="DELETE" label="Delete"
            title="Delete Aisha Rahman?" confirm="Delete account">This cannot be undone.</x-confirm-action>
    Without an action it confirms the form it sits in (for forms with fields, like a rejection note):
        <form ...> <x-form.textarea ... /> <x-confirm-action label="Reject proof" trigger="button" title="..." /> </form>
    trigger: "link" (table action, default) or "button" (full button). Behaviour: resources/js/confirm-dialog.js.
--}}
@props([
    'action' => null,
    'method' => 'POST',
    'label',
    'title',
    'confirm' => null,
    'variant' => 'danger',
    'trigger' => 'link',
    'triggerClass' => null,
])

@php
    $dialogId = 'confirm-'.Str::random(8);
    $buttonVariant = $variant === 'danger' ? 'danger' : 'primary';
    // The button that opens the dialog is outlined for danger, so it does not outweigh the page's main action;
    // the dialog's own confirm button stays solid.
    $triggerVariant = $variant === 'danger' ? 'danger-secondary' : 'primary';
@endphp

<div x-data="confirmDialog" x-on:keydown.escape.window="close()" {{ $attributes->class($trigger === 'button' ? 'block' : 'inline') }} data-confirm>
    @if ($trigger === 'button')
        <x-button type="button" :variant="$triggerVariant" class="{{ $triggerClass }}" x-on:click="show()" aria-haspopup="dialog" aria-controls="{{ $dialogId }}" data-confirm-trigger>{{ $label }}</x-button>
    @else
        <x-table.action type="button" :variant="$variant" x-on:click="show()" aria-haspopup="dialog" aria-controls="{{ $dialogId }}" data-confirm-trigger>{{ $label }}</x-table.action>
    @endif

    <div x-cloak x-show="open" class="fixed inset-0 z-50 flex items-center justify-center bg-ink/40 p-4" data-confirm-dialog>
        <div
            id="{{ $dialogId }}"
            x-ref="panel"
            role="alertdialog"
            aria-modal="true"
            aria-labelledby="{{ $dialogId }}-title"
            aria-describedby="{{ $dialogId }}-text"
            x-on:click.outside="close()"
            x-on:keydown.tab="trap($event)"
            class="w-full max-w-md rounded-card bg-card p-6 text-left whitespace-normal shadow-lg"
        >
            <h2 id="{{ $dialogId }}-title" class="text-lg font-semibold text-ink">{{ $title }}</h2>
            <p id="{{ $dialogId }}-text" class="mt-2 text-sm text-muted">{{ $slot }}</p>

            @if ($action)
                <form method="POST" action="{{ $action }}" class="mt-6 flex flex-wrap justify-end gap-3">
                    @csrf
                    @method($method)
                    <x-button variant="secondary" type="button" x-ref="cancel" x-on:click="close()">Cancel</x-button>
                    <x-button :variant="$buttonVariant" data-confirm-submit>{{ $confirm ?? $label }}</x-button>
                </form>
            @else
                <div class="mt-6 flex flex-wrap justify-end gap-3">
                    <x-button variant="secondary" type="button" x-ref="cancel" x-on:click="close()">Cancel</x-button>
                    <x-button :variant="$buttonVariant" data-confirm-submit>{{ $confirm ?? $label }}</x-button>
                </div>
            @endif
        </div>
    </div>
</div>
