{{-- Full-width "Add ..." button under a class setup card's rows; shown once its route exists. --}}
@if (Route::has($route))
    <x-button variant="secondary" :href="route($route)" class="mt-2 w-full">{{ $label }}</x-button>
@endif
