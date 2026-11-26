{{-- Announcement fields (Figma A8): title, message (plain text), event date and audience. Needs $action, $method, $submit, $announcement (null when new). --}}
<form method="POST" action="{{ $action }}" class="space-y-4" novalidate>
    @csrf
    @method($method)

    <x-form.input name="title" label="Title" :value="$announcement?->title" placeholder="Enter announcement title" required />
    <x-form.textarea name="message" label="Message" :value="$announcement?->message" rows="4" placeholder="Write your message" hint="Plain text; line breaks are kept." required />

    <div class="grid gap-4 sm:grid-cols-2">
        <x-form.input name="event_date" label="Event date" type="date" :value="$announcement?->event_date?->toDateString()" hint="Optional." />
        <x-form.select name="audience" label="Audience" :options="App\Enums\AnnouncementAudience::options()" :selected="$announcement?->audience?->value ?? 'all'" required />
    </div>

    <div class="flex justify-end gap-3">
        <x-button variant="secondary" :href="route('admin.announcements.index')">Cancel</x-button>
        <x-button>{{ $submit }}</x-button>
    </div>
</form>
