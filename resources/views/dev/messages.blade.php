{{-- Local dev inbox (/dev/messages): messages that would go to Telegram before Phase J. Never logged. --}}
<x-layouts::document title="Dev inbox">
    <main class="mx-auto max-w-4xl space-y-6 px-4 py-10 sm:px-6">
        <x-page-header title="Dev inbox" subtitle="Local only. Messages that would be sent to Telegram, newest first, kept for {{ $minutes }} minutes.">
            <x-slot:actions>
                <x-button variant="secondary" :href="route('dev.messages')">Refresh</x-button>
            </x-slot>
        </x-page-header>

        <x-card :padded="false">
            <x-table :headers="['Sent', 'Chat', 'Message']" empty-message="No messages yet. Sign up and use Simulate link, or log in once the OTP step exists.">
                @foreach ($messages as $message)
                    <tr>
                        <x-table.cell muted class="whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($message['sent_at'])->format('g:i:s A') }}</x-table.cell>
                        <x-table.cell muted class="whitespace-nowrap">{{ $message['chat_id'] }}</x-table.cell>
                        <x-table.cell class="whitespace-pre-line">{{ $message['text'] }}</x-table.cell>
                    </tr>
                @endforeach
            </x-table>
        </x-card>
    </main>
</x-layouts::document>
