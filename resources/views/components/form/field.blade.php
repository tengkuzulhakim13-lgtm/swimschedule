{{-- Wrapper used by the form field components: label above, hint and error below. --}}
@props(['for', 'label', 'hint' => null, 'hintId' => null, 'error' => null, 'errorId' => null])

<div {{ $attributes->class('space-y-1.5') }}>
    <label for="{{ $for }}" class="block text-sm font-medium text-ink">{{ $label }}</label>

    {{ $slot }}

    @if ($hint)
        <p id="{{ $hintId }}" class="text-sm text-muted">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $errorId }}" class="text-sm text-danger">{{ $error }}</p>
    @endif
</div>
