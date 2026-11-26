<header {{ $attributes->class('border-b border-border bg-card') }}>
    <div class="flex min-h-17.5 flex-wrap items-center gap-x-8 gap-y-3 px-4 py-3 sm:px-12">
        <a href="{{ url('/') }}"><x-logo /></a>

        <nav aria-label="Main" class="order-last w-full sm:order-none sm:w-auto sm:flex-1">
            <ul class="flex flex-wrap gap-x-7 gap-y-2 text-sm">
                @foreach ($items as $item)
                    <li>
                        @if ($item['available'])
                            <a
                                href="{{ $item['href'] }}"
                                @if ($item['active']) aria-current="page" @endif
                                @class([
                                    'transition-colors hover:text-primary',
                                    'font-medium text-primary' => $item['active'],
                                    'text-muted' => ! $item['active'],
                                ])
                            ><span data-nav-label>{{ $item['label'] }}</span></a>
                        @else
                            <span aria-disabled="true" class="cursor-not-allowed text-muted/60"><span data-nav-label>{{ $item['label'] }}</span> <span class="text-xs">(soon)</span></span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="ml-auto flex items-center gap-4">
            <x-logout-button variant="topbar" />

            @if ($initial() !== '')
                <a href="{{ route('profile.show') }}" class="inline-flex size-9 items-center justify-center rounded-full bg-primary-soft text-sm font-semibold text-primary hover:bg-primary/20" title="{{ $userName }}: profile">
                    <span aria-hidden="true">{{ $initial() }}</span>
                    <span class="sr-only">Profile of {{ $userName }}</span>
                </a>
            @endif
        </div>
    </div>
</header>
