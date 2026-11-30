{{--
    The one place flash messages are shown (I1). Used by the guest, app and wizard layouts, so pages never
    print session messages themselves.
    - session('status'): success after a save, delete, approval or rejection.
    - session('error'): an action was refused (the reason is the message).
    - validation errors: a short summary; each field still shows its own message.
    Messages are always escaped.
--}}
@php
    $success = session('status');
    $failure = session('error');
    $invalid = ! $failure && isset($errors) && $errors->any();
@endphp

@if ($success || $failure || $invalid)
    <div {{ $attributes->class('space-y-3') }} data-flash data-no-print>
        @if ($success)
            <x-banner type="success" data-flash-success>{{ $success }}</x-banner>
        @endif

        @if ($failure)
            <x-banner type="error" data-flash-error>{{ $failure }}</x-banner>
        @elseif ($invalid)
            <x-banner type="error" data-flash-error>Please check the messages below and try again.</x-banner>
        @endif
    </div>
@endif
