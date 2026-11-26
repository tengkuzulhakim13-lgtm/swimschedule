{{--
    Personal information (Figma 08). Instructors also edit their bio, members their emergency contact.
    Also used by the admin's user edit page with $action and $cancelUrl (defaults: the signed-in user's profile).
--}}
<x-card title="Personal information">
    <form method="POST" action="{{ $action ?? route('profile.update') }}" class="space-y-4" novalidate>
        @csrf
        @method('PUT')

        <div class="grid gap-4 sm:grid-cols-2">
            <x-form.input name="first_name" label="First name" :value="$firstName" autocomplete="given-name" required />
            <x-form.input name="last_name" label="Last name" :value="$lastName" autocomplete="family-name" />
            <x-form.input name="email" label="Email" type="email" :value="$user->email" autocomplete="email" required />
            <x-form.input name="phone" label="Phone number" type="tel" :value="$user->phone" placeholder="01X-XXXXXXX" autocomplete="tel" />
        </div>

        @if ($user->role === App\Enums\Role::Instructor)
            <x-form.textarea name="bio" label="Bio" :value="$profile?->bio" rows="3" placeholder="Your coaching experience" />
        @elseif ($user->role === App\Enums\Role::Member)
            <x-form.input name="emergency_contact" label="Emergency contact" :value="$profile?->emergency_contact" placeholder="Name and phone number" />
        @endif

        <div class="flex justify-end gap-3">
            <x-button variant="secondary" :href="$cancelUrl ?? route('profile.show')">Cancel</x-button>
            <x-button>Save changes</x-button>
        </div>
    </form>
</x-card>
