@php $user = auth()->user(); $isEmployer = $user?->isEmployer(); @endphp
<x-layouts.app :title="__('ui.createPost')">
    <div class="animate-fade-up space-y-4 px-4 py-4 pb-8">
        <div>
            <h1 class="text-[19px] font-extrabold tracking-tight">{{ __('ui.createPost') }}</h1>
            <p class="muted text-[13px]">{{ __('ui.feedSubtitle') }}</p>
        </div>

        @unless ($isEmployer)
            <x-alert>{{ __('ui.employerOnlyDesc') }}</x-alert>
        @endunless

        <div class="grid grid-cols-2 gap-2.5">
            @foreach ([
                ['image', 'postTypeImage', __('ui.imageHint')],
                ['gallery', 'postTypeGallery', __('ui.galleryHint', ['max' => config('mdjob.uploads.gallery_max_images')])],
                ['video', 'postTypeVideo', __('ui.videoWillCompress')],
                ['text', 'postTypeText', __('ui.bodyPlaceholder')],
            ] as [$icon, $label, $hint])
                <div class="flex flex-col gap-2 rounded-2xl border surface p-4">
                    <x-icon :name="$icon" :size="22" class="text-brand-600 dark:text-brand-300" />
                    <span class="text-[13.5px] font-bold">{{ __('ui.'.$label) }}</span>
                    <span class="muted text-[12px] leading-snug">{{ $hint }}</span>
                </div>
            @endforeach
        </div>

        @if ($isEmployer)
            @include('partials.compose-trigger', ['variant' => 'button'])
        @elseif ($user)
            <x-button full :href="route('onboarding.employer')"><x-icon name="plus" :size="17" /> {{ __('ui.switchToEmployer') }}</x-button>
        @else
            @include('partials.compose-trigger', ['variant' => 'button', 'label' => __('ui.signIn')])
        @endif

        @if ($isEmployer)
            <div class="pt-2">
                <h2 class="mb-2.5 text-[15px] font-bold tracking-tight">{{ __('ui.myPosts') }}</h2>
                @forelse ($myPosts as $post)
                    <div class="mb-3">
                        <x-post-card :post="$post" :compact="true" />
                        @if ($post->status === 'rejected' && $post->rejection_reason)
                            <x-alert tone="danger" class="mt-2">{{ $post->rejection_reason }}</x-alert>
                        @endif
                        <form method="POST" action="{{ route('employer.posts.destroy', $post) }}" class="mt-2 text-right"
                              x-data x-on:submit="if (! confirm(@js(__('ui.delete').'?'))) $event.preventDefault()">
                            @csrf @method('DELETE')
                            <button type="submit" class="text-[12.5px] font-semibold text-red-600 dark:text-red-300">{{ __('ui.delete') }}</button>
                        </form>
                    </div>
                @empty
                    <x-empty :title="__('ui.noPosts')" class="mx-0" />
                @endforelse
            </div>
        @endif
    </div>
</x-layouts.app>
