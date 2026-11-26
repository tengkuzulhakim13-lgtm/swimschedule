{{-- Admin edits an instructor's or member's details (F4). Role, status and username are shown, never edited here. --}}
<x-layouts::app title="Edit user" :subtitle="($profile?->full_name ?? $user->username).' · '.config('navigation.'.$user->role->value.'.label')" current-path="admin/users">
    <div class="grid items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
        <x-card title="Account">
            <dl class="space-y-3 text-sm">
                <div class="flex justify-between gap-4">
                    <dt class="text-muted">Username</dt>
                    <dd class="font-medium text-ink" data-username>{{ $user->username }}</dd>
                </div>
                <div class="flex justify-between gap-4">
                    <dt class="text-muted">Role</dt>
                    <dd class="font-medium text-ink">{{ config("navigation.{$user->role->value}.label") }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-muted">Status</dt>
                    <dd><x-badge :status="$user->status->value" /></dd>
                </div>
            </dl>
            <p class="mt-4 text-xs text-muted">Change the status with Approve, Deactivate or Activate on the user list.</p>
        </x-card>

        @include('profile.partials.details-form', [
            'action' => route('admin.users.update', $user),
            'cancelUrl' => route('admin.users.index'),
        ])
    </div>
</x-layouts::app>
