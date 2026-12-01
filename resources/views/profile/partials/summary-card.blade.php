{{-- Profile summary: initials, name, email, account status, read-only username and role, Telegram link state. --}}
<x-card data-profile-summary>
    <div class="flex flex-col items-center pt-1 text-center">
        <x-avatar :name="$profile?->full_name ?? $user->username" size="lg" />
        <p class="mt-4 text-lg font-semibold text-ink">{{ $profile?->full_name ?? $user->username }}</p>
        <p class="mt-1 text-sm break-all text-muted">{{ $user->email }}</p>
        <x-badge :status="$user->status->value" class="mt-2" />
    </div>

    <dl class="mt-6 space-y-3 border-t border-border pt-4 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-muted">Username</dt>
            <dd class="font-medium text-ink" data-username>{{ $user->username }}</dd>
        </div>
        <div class="flex justify-between gap-4">
            <dt class="text-muted">Role</dt>
            <dd class="font-medium text-ink">{{ config("navigation.{$user->role->value}.label") }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-muted">Telegram</dt>
            <dd>
                @if ($user->telegram_linked_at)
                    <x-badge status="active" label="Linked" />
                @else
                    <x-badge status="pending" label="Not linked" />
                @endif
            </dd>
        </div>
    </dl>

    @if ($user->telegram_linked_at)
        {{-- Unlink Telegram (approved addition): the current password, sent only from the shared confirmation dialog. --}}
        <form method="POST" action="{{ route('profile.telegram.unlink') }}" class="mt-4 space-y-3 text-sm" data-telegram-unlink novalidate>
            @csrf
            <x-form.input name="unlink_password" type="password" label="Current password" autocomplete="current-password" required />
            <x-confirm-action trigger="button" variant="danger" label="Unlink Telegram" title="Unlink Telegram?" confirm="Unlink" trigger-class="w-full">
                Login codes and class reminders will stop. You will need to link Telegram again before you can log in.
            </x-confirm-action>
        </form>
    @endif

    @unless ($user->telegram_linked_at)
        <div class="mt-4 space-y-3 text-sm">
            <p class="text-muted">Link Telegram to receive your login codes and class reminders.</p>

            @if (session('telegram_link'))
                <x-button :href="session('telegram_link')" target="_blank" rel="noopener" class="w-full">Open Telegram and press Start</x-button>
                <p class="text-xs text-muted">The link works once and expires in 15 minutes.</p>
            @else
                @if (session('telegram_error'))
                    <x-banner type="error">{{ session('telegram_error') }}</x-banner>
                @endif
                <form method="POST" action="{{ route('profile.telegram') }}">
                    @csrf
                    <x-button variant="secondary" class="w-full">Link Telegram</x-button>
                </form>
            @endif
        </div>
    @endunless
</x-card>
