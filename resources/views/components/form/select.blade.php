<x-form.field :for="$id" :label="$label" :hint="$hint" :hint-id="$hintId()" :error="$error" :error-id="$errorId()">
    <select
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($describedBy()) aria-describedby="{{ $describedBy() }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->class([
            'block w-full rounded-control border bg-card px-3.5 py-2.5 text-sm text-ink',
            'focus:outline-2 focus:outline-offset-1 focus:outline-primary',
            'border-danger focus:border-danger' => $error,
            'border-border focus:border-primary' => ! $error,
        ]) }}
    >
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected($isSelected($value))>{{ $text }}</option>
        @endforeach
    </select>
</x-form.field>
