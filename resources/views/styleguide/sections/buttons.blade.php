<x-styleguide.section id="buttons" title="Buttons" description="x-button: primary, secondary and danger. Add href to render a link.">
    <div class="flex flex-wrap items-center gap-3">
        <x-button type="button">+ Create session</x-button>
        <x-button type="button" variant="secondary">Calendar view</x-button>
        <x-button type="button" variant="danger">Delete user</x-button>
    </div>

    <h3 class="mt-6 font-semibold">As links</h3>
    <div class="mt-3 flex flex-wrap items-center gap-3">
        <x-button href="#buttons">Primary link</x-button>
        <x-button href="#buttons" variant="secondary">Secondary link</x-button>
        <x-button href="#buttons" variant="danger">Danger link</x-button>
    </div>

    <h3 class="mt-6 font-semibold">Disabled and full width</h3>
    <div class="mt-3 flex flex-wrap items-center gap-3">
        <x-button type="button" disabled>Primary disabled</x-button>
        <x-button type="button" variant="secondary" disabled>Secondary disabled</x-button>
    </div>
    <div class="mt-3 max-w-md">
        <x-button type="button" class="w-full">Create account</x-button>
    </div>
</x-styleguide.section>
