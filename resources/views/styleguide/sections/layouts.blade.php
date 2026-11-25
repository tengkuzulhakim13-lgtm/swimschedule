<x-styleguide.section title="Page layouts" description="Full-page previews with sample content. Open each one and compare it with Figma at 1440 px wide.">
    <div class="flex flex-wrap gap-3">
        <x-button variant="secondary" :href="route('styleguide.guest')">Guest layout (split screen)</x-button>
        <x-button variant="secondary" :href="route('styleguide.app')">App layout (sidebar)</x-button>
        <x-button variant="secondary" :href="route('styleguide.wizard')">Wizard layout (booking steps)</x-button>
    </div>
</x-styleguide.section>
