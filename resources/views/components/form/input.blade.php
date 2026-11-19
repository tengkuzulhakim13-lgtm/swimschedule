<x-form.field :for="$id" :label="$label" :hint="$hint" :hint-id="$hintId()" :error="$error" :error-id="$errorId()">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        value="{{ $currentValue() }}"
        @if ($describedBy()) aria-describedby="{{ $describedBy() }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'block w-full rounded-control border bg-card px-3.5 py-2.5 text-sm text-ink placeholder:text-muted',
            'focus:outline-none focus:ring-2 focus:ring-primary-soft',
            'border-danger focus:border-danger' => $error,
            'border-border focus:border-primary' => ! $error,
        ]) }}
    >
</x-form.field>
