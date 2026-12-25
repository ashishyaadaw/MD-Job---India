<x-layouts.app :title="__('ui.cvHeading')">
    <div class="animate-fade-up">
        <x-page-header :title="__('ui.cvHeading')" :back="route('services.index')" />
        <livewire:cv-matcher />
    </div>
</x-layouts.app>
