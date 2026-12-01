{{-- Admin edits one booking (F12): its status and the class it is on (same level; a full or cancelled class is refused). --}}
<x-layouts::app title="Edit booking" :subtitle="$booking->swimmer->full_name.' · '.$booking->swimmer->member->full_name" current-path="admin/bookings">
    <x-card title="Booking" class="max-w-2xl">
        <dl class="mb-5 grid gap-3 text-sm sm:grid-cols-2">
            <div>
                <dt class="text-muted">Package</dt>
                <dd class="font-medium text-ink">{{ $booking->enrolment->package->name }}</dd>
            </div>
            <div>
                <dt class="text-muted">Current class</dt>
                <dd class="font-medium text-ink">{{ $booking->classSession->skillLevel->name }}, <x-date-time :date="$booking->classSession->session_date" :time="$booking->classSession->start_time" /></dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="space-y-4" novalidate>
            @csrf
            @method('PUT')

            <x-form.select
                name="class_session_id"
                label="Class"
                :options="$sessions->mapWithKeys(fn ($s) => [$s->id => $s->session_date->format('D j M Y').' '.Carbon\Carbon::parse($s->start_time)->format('g:i A').' · '.$s->pool->name.' · '.$s->instructor->full_name])->all()"
                :selected="$booking->class_session_id"
                hint="Classes of the same level from today on. A full or cancelled class is refused."
                required
            />
            <x-form.select name="status" label="Status" :options="['pending' => 'Pending', 'confirmed' => 'Confirmed']" :selected="$booking->status->value" hint="To cancel the booking, use Cancel on the bookings list." required />

            <div class="flex justify-end gap-3">
                <x-button variant="secondary" :href="route('admin.bookings.index')">Back</x-button>
                <x-button>Save booking</x-button>
            </div>
        </form>
    </x-card>
</x-layouts::app>
