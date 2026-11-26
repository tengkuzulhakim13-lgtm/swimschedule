{{-- Temporary landing page after login (D4/D5). Replaced by the role dashboards in D9 and D10. --}}
<x-layouts::guest title="Dashboard" heading="You are logged in">
    <x-banner>Signed in as <strong>{{ $user->username }}</strong> ({{ ucfirst($user->role->value) }}). Your dashboard is added in a later step.</x-banner>
</x-layouts::guest>
