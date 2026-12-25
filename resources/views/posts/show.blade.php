<x-layouts.app :title="$post->role->get()">
    <div class="animate-fade-up">
        <x-page-header :title="$post->role->get()" :subtitle="($post->author?->employerProfile?->organization_name ?? '').' · '.__('ui.employerPost')" :back="route('home')" />
        <div class="sm:px-4">
            <x-post-card :post="$post" />
        </div>
        @if ($post->isPublished() && auth()->id() !== $post->user_id)
            <div class="px-4 pt-4">
                @include('partials.report-form', ['type' => 'post', 'id' => $post->id])
            </div>
        @endif
    </div>
</x-layouts.app>
