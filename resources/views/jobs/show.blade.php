@php
    $user = auth()->user();
    $applyLabel = \App\Support\Nav::applyLabel($job->apply_mode);
    $isOwner = $user && $job->employer_id === $user->id;
@endphp
<x-layouts.app :title="$job->title->get()" :description="\Illuminate\Support\Str::limit($job->description->get(), 150)">
    <div class="animate-fade-up">
        <x-page-header :title="$job->title->get()" :subtitle="$job->employerName().' · '.$job->city.', '.($job->country_code === 'IN' ? $job->state : $job->countryName())" :back="url()->previous() !== url()->current() ? url()->previous() : route('jobs.index')" />

        <div class="space-y-4 px-4 pb-6">
            @unless ($job->isLive())
                <x-alert tone="saffron">{{ __('ui.status') }}: {{ $job->status }} @if ($job->rejection_reason) — {{ $job->rejection_reason }} @endif</x-alert>
            @endunless

            <div class="flex items-center gap-3">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-brand-500/10 text-[21px]" aria-hidden="true">{{ $job->category?->icon }}</span>
                <div class="min-w-0">
                    <p class="text-[16px] font-black text-brand-700 dark:text-brand-300">{{ $job->salary_label }}</p>
                    <p class="muted flex items-center gap-1 text-[12.5px]">
                        <x-icon name="pin" :size="13" />
                        {{ $job->city }}, {{ $job->state }}, {{ $job->countryName() }}
                        @if ($job->distance_km !== null) · <span title="{{ __('ui.distanceNote') }}">{{ rtrim(rtrim(number_format($job->distance_km, 1), '0'), '.') }} {{ __('ui.km') }}</span> @endif
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-1.5">
                @if ($job->category)<x-badge tone="brand">{{ $job->category->name }}</x-badge>@endif
                <x-badge>{{ __('ui.'.(\App\Support\Nav::employmentLabels()[$job->employment_type] ?? 'typeFullTime')) }}</x-badge>
                <x-badge>{{ $job->vacancies }} {{ __('ui.vacancies') }}</x-badge>
                @if ($job->isVerifiedEmployer())
                    <x-badge tone="success"><x-icon name="check" :size="11" :stroke="3" /> {{ __('ui.verifiedEmployer') }}</x-badge>
                @endif
                @if ($job->licence_supported)<x-badge tone="saffron">{{ __('ui.licenceBacked') }}</x-badge>@endif
                <x-demo-badge :show="$job->is_demo" />
            </div>

            <section>
                <h2 class="mb-1.5 text-[13.5px] font-bold">{{ __('ui.jobDescription') }}</h2>
                <p class="whitespace-pre-line text-[13.5px] leading-relaxed">{{ $job->description }}</p>
            </section>

            <section class="grid grid-cols-2 gap-3 rounded-2xl border page-bg px-3.5 py-3 text-[13px]">
                <div class="min-w-0">
                    <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.qualification') }}</p>
                    <p class="font-semibold">{{ $job->qualification->isEmpty() ? '—' : $job->qualification }}</p>
                </div>
                <div class="min-w-0">
                    <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.experience') }}</p>
                    <p class="font-semibold">{{ $job->experience->isEmpty() ? '—' : $job->experience }}</p>
                </div>
                <div class="min-w-0">
                    <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.reference') }}</p>
                    <p class="font-semibold">{{ $job->reference }}</p>
                </div>
                <div class="min-w-0">
                    <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.deadline') }}</p>
                    <p class="font-semibold">{{ fmt_date($job->expires_at) }}</p>
                </div>
            </section>

            @if ($job->skills->isNotEmpty())
                <section>
                    <h2 class="mb-1.5 text-[13.5px] font-bold">{{ __('ui.skills') }}</h2>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($job->skills as $skill)<x-badge tone="brand">{{ $skill->name }}</x-badge>@endforeach
                    </div>
                </section>
            @endif

            @if ($job->centre)
                <section class="rounded-2xl border border-brand-500/30 bg-brand-500/8 p-3.5">
                    <p class="text-[11px] font-bold uppercase tracking-wide text-brand-700 dark:text-brand-300">{{ __('ui.scopeCenter') }}</p>
                    <p class="mt-1 text-[13.5px] font-bold">{{ $job->centre->name }}</p>
                    <p class="muted text-[12px]">{{ $job->centre->address }} · {{ $job->centre->timings }}</p>
                    @if ($job->centre->phone)
                        <a href="{{ $job->centre->telHref() }}" class="mt-2 inline-flex items-center gap-1.5 text-[12.5px] font-bold text-brand-700 dark:text-brand-300">
                            <x-icon name="phone" :size="13" /> {{ $job->centre->phone }}
                        </a>
                    @endif
                </section>
            @endif

            @if ($job->apply_mode === 'walkin' && $job->walkin_details)
                <section class="rounded-2xl border px-3.5 py-3">
                    <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.walkinDetails') }}</p>
                    <p class="text-[13.5px]">{{ $job->walkin_details }}</p>
                </section>
            @endif

            <section class="rounded-2xl border px-3.5 py-3">
                <p class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.contact') }}</p>
                @if ($canSeeContact)
                    <p class="text-[13.5px] font-semibold">
                        @if ($job->contact_phone)<a href="{{ $job->telHref() }}" class="hover:underline">{{ $job->contact_phone }}</a>@endif
                        @if ($job->contact_email) · <a href="mailto:{{ $job->contact_email }}" class="hover:underline">{{ $job->contact_email }}</a>@endif
                        @if (! $job->contact_phone && ! $job->contact_email) — @endif
                    </p>
                @else
                    <a href="{{ route('login') }}" class="text-[13px] font-semibold text-brand-600 dark:text-brand-300">{{ __('ui.signInToSeeContact') }}</a>
                @endif
            </section>

            @if ($job->apply_mode !== 'online')
                <x-alert tone="brand" icon="building">{{ $job->apply_mode === 'walkin' ? __('ui.interestExplainWalkin') : __('ui.interestExplainCentre') }}</x-alert>
            @endif

            <x-alert tone="saffron">{{ __('ui.safetyBody') }} <a href="{{ route('services.show', 'verifier') }}" class="font-bold underline">{{ __('ui.verifyNow') }}</a></x-alert>

            @if ($job->isLive() && ! $isOwner)
                @include('partials.report-form', ['type' => 'job', 'id' => $job->id])
            @endif
        </div>

        {{-- Sticky action footer (mirrors the prototype's sheet footer). --}}
        <div class="sticky bottom-[76px] z-10 border-t surface px-4 py-3 lg:bottom-0">
            <div class="flex gap-2">
                @if ($isOwner)
                    <x-button variant="outline" :href="route('employer.jobs.edit', $job)"><x-icon name="edit" :size="16" /> {{ __('ui.edit') }}</x-button>
                    <x-button full :href="route('employer.jobs.applications', $job)"><x-icon name="list" :size="16" /> {{ __('ui.applicationsReceived') }}</x-button>
                @elseif ($job->isLive())
                    <livewire:save-button type="job" variant="button" :target-id="$job->id" :saved="app(\App\Services\ViewerState::class)->savedJob($job->id)" key="detail-save" />
                    @if ($application)
                        <x-button full variant="outline" :href="route('applications.show', $application)">
                            <x-icon name="check" :size="16" /> {{ $application->type === 'online' ? __('ui.applied') : __('ui.interestRecorded') }} · {{ __('ui.status_'.$application->status) }}
                        </x-button>
                    @elseif (! $user)
                        <form method="POST" action="{{ route('intent.store') }}" class="flex-1">
                            @csrf
                            <input type="hidden" name="type" value="apply_job">
                            <input type="hidden" name="id" value="{{ $job->id }}">
                            <x-button type="submit" full><x-icon name="send" :size="16" /> {{ $job->apply_mode === 'online' ? $applyLabel : __('ui.recordInterest') }}</x-button>
                        </form>
                    @elseif ($user->can('apply', $job))
                        <x-button full :href="route('jobs.apply.create', $job)"><x-icon name="send" :size="16" /> {{ $job->apply_mode === 'online' ? $applyLabel : __('ui.recordInterest') }}</x-button>
                    @else
                        <p class="muted flex-1 self-center text-[12.5px]">{{ __('ui.seekerOnly') }}</p>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-layouts.app>
