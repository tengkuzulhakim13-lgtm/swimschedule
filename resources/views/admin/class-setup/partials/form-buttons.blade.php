{{-- Cancel (back to class setup) and the submit button of a class setup form. --}}
<div class="flex justify-end gap-3">
    <x-button variant="secondary" :href="route('admin.class-setup')">Cancel</x-button>
    <x-button>{{ $submit }}</x-button>
</div>
