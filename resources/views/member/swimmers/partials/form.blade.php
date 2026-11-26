{{-- Add a swimmer, or (with $editing) edit one. The emergency contact is the account's, shared by every swimmer on it. --}}
<x-card :title="$editing ? 'Edit '.$editing->full_name : 'Add swimmer'" id="swimmer-form" data-swimmer-form>
    <form method="POST" action="{{ $editing ? route('member.swimmers.update', $editing) : route('member.swimmers.store') }}" novalidate>
        @csrf
        @if ($editing)
            @method('PUT')
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            <x-form.input name="full_name" label="Full name" placeholder="Enter swimmer name" :value="$editing?->full_name" required />
            <x-form.input name="date_of_birth" label="Date of birth" type="date" :max="today()->toDateString()" :value="$editing?->date_of_birth->toDateString()" required />
            <x-form.select name="skill_level_id" label="Skill level" :options="$levels" :selected="$editing?->skill_level_id" placeholder="Select level" required />
            <x-form.input name="emergency_contact" label="Emergency contact" type="tel" placeholder="Enter phone number"
                hint="One number for your whole account." :value="$member->emergency_contact" required />
        </div>

        <div class="mt-5 flex justify-end gap-3">
            <x-button variant="secondary" :href="route('member.swimmers.index')">Cancel</x-button>
            <x-button>Save swimmer</x-button>
        </div>
    </form>
</x-card>
