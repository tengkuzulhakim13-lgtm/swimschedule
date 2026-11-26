{{-- Profile page for every role (Figma 08): summary card, personal information, change password. --}}
<x-layouts::app title="My profile" subtitle="Manage your personal information and password">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif

    <div class="grid items-start gap-6 lg:grid-cols-[340px_minmax(0,1fr)]">
        @include('profile.partials.summary-card')

        <div class="space-y-6">
            @include('profile.partials.details-form')
            @include('profile.partials.password-form')
        </div>
    </div>
</x-layouts::app>
