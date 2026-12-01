{{-- Edit one scheduled class session (F10), with the same banner area and form as the sessions page. --}}
<x-layouts::app title="Edit session" :subtitle="$session->session_date->format('D j M Y').', '.Carbon\Carbon::parse($session->start_time)->format('g:i A')" current-path="admin/sessions">
    @include('admin.sessions.partials.banners')

    <x-card title="Session" class="max-w-xl">
        @include('admin.sessions.partials.form', [
            'action' => route('admin.sessions.update', $session),
            'method' => 'PUT',
            'submit' => 'Save session',
        ])
        <x-button variant="secondary" :href="route('admin.sessions.index')" class="mt-3 w-full">Cancel</x-button>
    </x-card>
</x-layouts::app>
