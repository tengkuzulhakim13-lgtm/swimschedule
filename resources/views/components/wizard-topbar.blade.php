<header {{ $attributes->class('border-b border-border bg-card') }}>
    <div class="flex min-h-17.5 flex-wrap items-center gap-x-8 gap-y-3 px-4 py-3 sm:px-12">
        <a href="{{ url('/') }}"><x-logo /></a>

        <nav aria-label="Main" class="order-last w-full sm:order-none sm:w-auto sm:flex-1">
            <ul class="flex flex-wrap gap-x-7 gap-y-2 text-sm">
                @foreach ($items as $item)
                    <li>
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            @class([
                                'transition-colors hover:text-primary',
                                'font-medium text-primary' => $item['active'],
                                'text-muted' => ! $item['active'],
                            ])
                        >{{ $item['label'] }}</a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="ml-auto flex items-center gap-4">
            <x-logout-button variant="topbar" />

            @if ($initial() !== '')
                <span class="inline-flex size-9 items-center justify-center rounded-full bg-primary-soft text-sm font-semibold text-primary" title="{{ $userName }}">
                    <span aria-hidden="true">{{ $initial() }}</span>
                    <span class="sr-only">Signed in as {{ $userName }}</span>
                </span>
            @endif
        </div>
    </div>
</header>
