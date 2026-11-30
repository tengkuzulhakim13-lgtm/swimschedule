{{--
    Search box for filter bars: <x-search-input placeholder="Search by name or email" :value="request('search')" />
    The label is visually hidden but read by screen readers.
--}}
@props(['name' => 'search', 'label' => 'Search', 'value' => null, 'placeholder' => 'Search'])

<div {{ $attributes->only('class')->class('w-full sm:w-80') }}>
    <label for="{{ $name }}" class="sr-only">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="search"
        value="{{ $value }}"
        placeholder="{{ $placeholder }}"
        {{ $attributes->except('class')->class(
            'block w-full rounded-control border border-border bg-card px-3.5 py-2.5 text-sm text-ink placeholder:text-muted '
            .'focus:border-primary focus:outline-2 focus:outline-offset-1 focus:outline-primary'
        ) }}
    >
</div>
