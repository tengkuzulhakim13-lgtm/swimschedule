{{-- Shown instead of any dashboard to a pending or inactive account (D4). --}}
<x-layouts::guest :title="$heading" :heading="$heading">
    <x-banner :type="$user->status === \App\Enums\UserStatus::Pending ? 'info' : 'warning'">{{ $message }}</x-banner>

    <dl class="mt-5 space-y-3 rounded-control border border-border bg-page p-4 text-sm">
        <div class="flex justify-between gap-4">
            <dt class="text-muted">Signed in as</dt>
            <dd class="font-semibold text-ink">{{ $user->username }}</dd>
        </div>
        <div class="flex items-center justify-between gap-4">
            <dt class="text-muted">Account</dt>
            <dd><x-badge :status="$user->status->value" /></dd>
        </div>
    </dl>

    <x-logout-button variant="button" class="mt-5" />
</x-layouts::guest>
