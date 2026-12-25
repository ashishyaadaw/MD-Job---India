<x-layouts.app :title="__('ui.profileTitle')">
    <div class="animate-fade-up space-y-4 pb-8">
        <div class="mx-4 mt-4 rounded-3xl border surface p-4">
            <div class="flex items-center gap-3">
                <x-avatar :name="$user->name" :size="52" />
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[17px] font-extrabold">{{ $user->name }}</h1>
                    <p class="muted truncate text-[12.5px]">{{ $user->seekerProfile?->headline ?: __('ui.jobSeeker') }}@if ($user->seekerProfile?->city) · {{ $user->seekerProfile->city }}@endif</p>
                    <p class="muted truncate text-[12px]">{{ $user->maskedPhone() ?? $user->email }}</p>
                </div>
                <x-button variant="outline" :href="route('profile.edit')" class="!px-3"><x-icon name="edit" :size="16" /><span class="sr-only">{{ __('ui.edit') }}</span></x-button>
            </div>

            <div class="mt-4 flex flex-wrap gap-1.5">
                @forelse ($skills as $skill)
                    <x-chip>{{ $skill->name }}</x-chip>
                @empty
                    <p class="muted text-[12.5px]">{{ __('ui.addSkillsFirst') }}</p>
                @endforelse
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <x-button variant="outline" :href="route('profile.edit').'#cv'"><x-icon name="file" :size="16" /> {{ $user->cv ? __('ui.cvAttached') : __('ui.uploadCv') }}</x-button>
                <x-button variant="outline" :href="route('services.show', 'cv')"><x-icon name="spark" :size="16" /> {{ __('ui.svcCv') }}</x-button>
            </div>
        </div>

        <nav class="mx-4 grid grid-cols-3 gap-1 rounded-xl border p-1 text-[12.5px] font-bold" aria-label="{{ __('ui.profileTitle') }}">
            @foreach (['saved' => 'savedJobs', 'posts' => 'savedPosts', 'applications' => 'applications'] as $key => $label)
                <a href="{{ route('profile.show', ['tab' => $key]) }}" @if ($tab === $key) aria-current="page" @endif
                   class="rounded-lg px-2 py-2 text-center transition {{ $tab === $key ? 'bg-brand-600 text-white' : 'muted hover:bg-black/5 dark:hover:bg-white/10' }}">
                    {{ __('ui.'.$label) }} <span class="opacity-75">({{ fmt_num($counts[$key]) }})</span>
                </a>
            @endforeach
        </nav>

        <div class="space-y-3 px-4">
            @if ($tab === 'saved')
                @forelse ($savedJobs as $job)
                    <x-job-card :job="$job" />
                @empty
                    <x-empty :title="__('ui.noSaved')" class="!mx-0"><x-button class="mt-3" :href="route('jobs.index')">{{ __('ui.navJobs') }}</x-button></x-empty>
                @endforelse
                {{ $savedJobs->links() }}
            @elseif ($tab === 'posts')
                @forelse ($savedPosts as $post)
                    <x-post-card :post="$post" :compact="true" />
                @empty
                    <x-empty :title="__('portal.noSavedPosts')" class="!mx-0" />
                @endforelse
                {{ $savedPosts->links() }}
            @else
                @forelse ($applications as $application)
                    <a href="{{ route('applications.show', $application) }}" class="flex items-center gap-3 rounded-2xl border surface p-3.5 transition hover:border-brand-400">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-[14px] font-bold">{{ $application->jobListing?->title ?? '—' }}</p>
                            <p class="muted truncate text-[12px]">{{ $application->jobListing?->employerName() }} · {{ __('ui.submittedOn', ['date' => fmt_date($application->submitted_at)]) }}</p>
                        </div>
                        <x-badge :tone="\App\Support\Tone::applicationStatus($application->status)">{{ __('ui.status_'.$application->status) }}</x-badge>
                    </a>
                @empty
                    <x-empty :title="__('ui.noApplications')" class="!mx-0" />
                @endforelse
                {{ $applications->links() }}
            @endif
        </div>
    </div>
</x-layouts.app>
