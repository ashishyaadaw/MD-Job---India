<x-layouts.app :title="__('ui.verifierHeading')">
    <div class="animate-fade-up">
        <x-page-header :title="__('ui.verifierHeading')" :back="route('services.index')" />
        <livewire:verifier-lookup :samples="$samples" />
    </div>
</x-layouts.app>
