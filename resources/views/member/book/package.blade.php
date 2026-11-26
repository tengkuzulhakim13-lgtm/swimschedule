{{-- Booking step 1 (Figma 04): the swimmer and one package (price, number of classes, difficulty), then Continue. --}}
<x-layouts::wizard :step="1" title="Select your package" :user-name="$member->full_name"
    subtitle="Pick the package that suits your swimmer. You will choose class dates in the next step.">
    @if (session('status'))
        <x-banner>{{ session('status') }}</x-banner>
    @endif
    @if (session('error'))
        <x-banner type="error">{{ session('error') }}</x-banner>
    @endif
    @if ($errors->has('package_id'))
        <x-banner type="error" data-package-error>{{ $errors->first('package_id') }}</x-banner>
    @endif

    @if ($swimmers->isEmpty())
        <x-banner type="warning">Add a swimmer to your account first. <a href="{{ route('member.swimmers.index') }}" class="font-semibold underline">Go to My swimmers</a></x-banner>
    @else
        <form method="POST" action="{{ route('member.book.package.store') }}" class="space-y-6" novalidate>
            @csrf

            <div class="max-w-sm">
                <x-form.select name="swimmer_id" label="Swimmer" :options="$swimmers->pluck('full_name', 'id')->all()" :selected="$swimmerId" placeholder="Choose a swimmer" required />
            </div>

            <fieldset>
                <legend class="sr-only">Package</legend>
                <div class="grid gap-5 md:grid-cols-3" data-packages>
                    @foreach ($packages as $package)
                        @include('member.book.partials.package-card')
                    @endforeach
                </div>
            </fieldset>

            <div class="flex justify-end gap-3">
                <x-button variant="secondary" :href="route('member.dashboard')">Cancel</x-button>
                <x-button>Continue to class selection</x-button>
            </div>
        </form>
    @endif
</x-layouts::wizard>
