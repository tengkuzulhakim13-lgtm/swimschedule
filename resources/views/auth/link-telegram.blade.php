{{-- Link Telegram (after sign-up, or after the password step when not linked yet). Not in Figma yet. --}}
<x-layouts::guest title="Link Telegram" heading="Link Telegram" subheading="Login codes and class reminders are sent to you on Telegram.">
    @if (session('status'))
        <x-banner class="mb-4">{{ session('status') }}</x-banner>
    @endif

    <dl class="space-y-3 rounded-control border border-border bg-page p-4 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-muted">Your username</dt>
            <dd class="font-semibold text-ink">{{ $user->username }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-muted">Telegram</dt>
            <dd>
                @if ($user->telegram_linked_at)
                    <x-badge status="active" label="Linked" />
                @else
                    <x-badge status="pending" label="Not linked yet" />
                @endif
            </dd>
        </div>
    </dl>

    @if ($user->telegram_linked_at)
        <p class="mt-5 text-sm text-ink">Linked on {{ $user->telegram_linked_at->format('j M Y, g:i A') }}.</p>
        <p class="mt-2 text-sm text-muted">
            @if ($user->status === \App\Enums\UserStatus::Pending)
                Now wait for the admin to approve your account. You can log in with your username or email once it is approved.
            @else
                You can log in now with your username or email.
            @endif
        </p>
        <x-button :href="route('login')" class="mt-5 w-full">Go to log in</x-button>
    @else
        <ol class="mt-5 list-decimal space-y-1 pl-5 text-sm text-ink">
            <li>Tap <strong>Link Telegram</strong> to open the SwimSchedule bot.</li>
            <li>Press <strong>Start</strong> in Telegram.</li>
            <li>Come back here and tap <strong>Check again</strong>.</li>
        </ol>

        <div class="mt-5 space-y-3">
            @if ($linkUrl)
                <x-button :href="$linkUrl" target="_blank" rel="noopener" class="w-full">Link Telegram</x-button>
            @else
                <x-banner type="warning">The Telegram bot is not set up yet, so the link button is not available.</x-banner>
            @endif
            <x-button variant="secondary" :href="route('telegram.link')" class="w-full">Check again</x-button>
        </div>

        @if ($canSimulate)
            <form method="POST" action="{{ route('telegram.simulate') }}" class="mt-5 border-t border-border pt-5">
                @csrf
                <p class="mb-3 text-xs text-muted">Development only: link this account without the bot. Messages appear in the <a href="{{ route('dev.messages') }}" class="font-semibold text-primary hover:underline">dev inbox</a>.</p>
                <x-button variant="secondary" class="w-full">Simulate link</x-button>
            </form>
        @endif
    @endif
</x-layouts::guest>
