<x-layouts.app :title="__('ui.employerDashboard')">
    <div class="animate-fade-up space-y-4 pb-10">
        <div class="mx-4 mt-4 rounded-3xl border surface p-4">
            <div class="flex items-center gap-3">
                <x-avatar :name="(string) $profile->organization_name" :tone="$profile->avatar_tone" :size="52" />
                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-[17px] font-extrabold">{{ $profile->organization_name }}</h1>
                    <p class="muted truncate text-[12.5px]">{{ $user->name }} · {{ __('ui.employer') }}</p>
                    <div class="mt-1"><x-badge :tone="\App\Support\Tone::moderationStatus($profile->verification_status)">{{ __('portal.verification_'.$profile->verification_status) }}</x-badge></div>
                </div>
                <x-button variant="outline" :href="route('employer.profile.edit')" class="!px-3"><x-icon name="settings" :size="16" /><span class="sr-only">{{ __('ui.accountSettings') }}</span></x-button>
            </div>
            <dl class="mt-4 grid grid-cols-4 gap-2 text-center">
                @foreach (['live' => 'portal.statLive', 'pending' => 'ui.pendingReview', 'applications' => 'ui.applications', 'new' => 'portal.statNew'] as $key => $label)
                    <div class="rounded-xl bg-black/5 px-1 py-2 dark:bg-white/5">
                        <dt class="muted text-[10.5px] font-bold uppercase leading-tight">{{ __($label) }}</dt>
                        <dd class="text-[17px] font-black">{{ fmt_num($stats[$key]) }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-3 grid grid-cols-2 gap-2">
                @if ($canPost)
                    <x-button :href="route('employer.jobs.create')"><x-icon name="plus" :size="16" /> {{ __('portal.newJob') }}</x-button>
                @else
                    <x-button :href="route('verification.notice')" variant="outline">{{ __('portal.verifyContactFirst') }}</x-button>
                @endif
                <x-button variant="outline" :href="route('employer.posts.create')"><x-icon name="image" :size="16" /> {{ __('ui.createPost') }}</x-button>
            </div>
        </div>

        @if ($profile->verification_status !== 'verified')
            <x-alert tone="brand" icon="shield" class="mx-4">{{ __('portal.verificationNudge') }} <a href="{{ route('employer.profile.edit') }}#verification" class="font-bold underline">{{ __('portal.getVerified') }}</a></x-alert>
        @endif

        <section class="px-4">
            <div class="mb-2.5 flex items-center justify-between">
                <h2 class="text-[15px] font-bold">{{ __('ui.myJobs') }}</h2>
                <a href="{{ route('post.index') }}" class="text-[12.5px] font-semibold text-brand-600 dark:text-brand-300">{{ __('ui.myPosts') }} →</a>
            </div>
            <div class="hide-scrollbar mb-3 flex gap-1.5 overflow-x-auto">
                <x-chip :href="route('employer.dashboard')" :active="! $status">{{ __('portal.all') }}</x-chip>
                @foreach (['approved', 'pending', 'draft', 'rejected', 'closed', 'expired'] as $s)
                    <x-chip :href="route('employer.dashboard', ['status' => $s])" :active="$status === $s">{{ __('portal.job_status_'.$s) }}</x-chip>
                @endforeach
            </div>
            <div class="space-y-2.5">
                @forelse ($jobs as $job)
                    <div class="rounded-2xl border surface p-3.5">
                        <div class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-500/10 text-[18px]" aria-hidden="true">{{ $job->category?->icon }}</span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('jobs.show', $job) }}" class="block truncate text-[14px] font-bold hover:underline">{{ $job->title }}</a>
                                <p class="muted truncate text-[12px]">{{ $job->reference }} · {{ $job->city }} · {{ __('ui.postedOn', ['date' => fmt_date($job->created_at)]) }}</p>
                            </div>
                            <x-badge :tone="\App\Support\Tone::moderationStatus($job->status)">{{ __('portal.job_status_'.$job->status) }}</x-badge>
                        </div>
                        @if ($job->status === 'rejected' && $job->rejection_reason)
                            <p class="mt-2 rounded-xl bg-red-500/8 px-3 py-2 text-[12.5px] text-red-700 dark:text-red-300">{{ $job->rejection_reason }}</p>
                        @endif
                        <div class="mt-3 flex flex-wrap items-center gap-2 text-[12.5px]">
                            <a href="{{ route('employer.jobs.applications', $job) }}" class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 font-semibold">
                                <x-icon name="inbox" :size="14" /> {{ __('ui.applications') }} ({{ fmt_num($job->applications_count) }})
                                @if ($job->new_applications_count)<x-badge tone="saffron">{{ fmt_num($job->new_applications_count) }} {{ __('portal.statNew') }}</x-badge>@endif
                            </a>
                            @can('update', $job)
                                <a href="{{ route('employer.jobs.edit', $job) }}" class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 font-semibold"><x-icon name="edit" :size="14" /> {{ __('ui.edit') }}</a>
                            @endcan
                            @can('close', $job)
                                <form method="POST" action="{{ route('employer.jobs.close', $job) }}" onsubmit="return confirm(@js(__('portal.confirmClose')))">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 font-semibold text-red-600 dark:text-red-300"><x-icon name="close" :size="14" /> {{ __('portal.closeJob') }}</button>
                                </form>
                            @endcan
                        </div>
                    </div>
                @empty
                    <x-empty :title="__('portal.noJobsYet')" class="!mx-0" />
                @endforelse
                {{ $jobs->links() }}
            </div>
        </section>
    </div>
</x-layouts.app>
