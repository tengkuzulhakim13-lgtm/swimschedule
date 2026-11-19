<div class="space-y-1.5">
    <div class="flex items-center gap-2.5">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="checkbox"
            value="{{ $value }}"
            @checked($isChecked())
            @if ($describedBy()) aria-describedby="{{ $describedBy() }}" @endif
            @if ($error) aria-invalid="true" @endif
            {{ $attributes->class('size-4 rounded border-border accent-primary focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary') }}
        >
        <label for="{{ $id }}" class="text-sm text-ink">{{ $label }}</label>
    </div>

    @if ($hint)
        <p id="{{ $hintId() }}" class="pl-6.5 text-xs text-muted">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $errorId() }}" class="pl-6.5 text-sm text-danger">{{ $error }}</p>
    @endif
</div>
