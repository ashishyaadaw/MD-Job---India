@props(['job'])
@php
    $viewer = app(\App\Services\ViewerState::class);
    $applied = $viewer->applied($job->id);
@endphp
<article class="surface rounded-2xl border p-3.5 transition hover:border-brand-400">
    <div class="flex items-start gap-3">
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-brand-500/10 text-[19px]" aria-hidden="true">{{ $job->category?->icon }}</span>

        <a href="{{ route('jobs.show', $job) }}" class="min-w-0 flex-1 text-left">
            <h3 class="truncate text-[14.5px] font-bold">{{ $job->title }}</h3>
            <p class="muted truncate text-[12.5px]">{{ $job->employerName() }}</p>
            <p class="muted mt-1 flex items-center gap-1 truncate text-[12px]">
                <x-icon name="pin" :size="12" class="shrink-0" />
                {{ $job->city }}, {{ $job->country_code === 'IN' ? $job->state : $job->countryName() }}
                @if ($job->distance_km !== null)
                    <span class="font-semibold text-brand-600 dark:text-brand-300">· {{ rtrim(rtrim(number_format($job->distance_km, 1), '0'), '.') }} {{ __('ui.km') }}</span>
                @endif
            </p>
        </a>

        <livewire:save-button type="job" :target-id="$job->id" :saved="$viewer->savedJob($job->id)" :key="'save-job-'.$job->id" />
    </div>

    <p class="mt-2.5 text-[13.5px] font-bold text-brand-700 dark:text-brand-300">{{ $job->salary_label }}</p>

    <div class="mt-2 flex flex-wrap items-center gap-1.5">
        @if ($job->category)<x-badge>{{ $job->category->name }}</x-badge>@endif
        <x-badge>{{ __('ui.'.(\App\Support\Nav::employmentLabels()[$job->employment_type] ?? 'typeFullTime')) }}</x-badge>
        <x-badge>{{ $job->vacancies }} {{ __('ui.vacancies') }}</x-badge>
        @if ($job->isVerifiedEmployer())
            <x-badge tone="brand"><x-icon name="check" :size="11" :stroke="3" /> {{ __('ui.verified') }}</x-badge>
        @endif
        @if ($job->licence_supported)<x-badge tone="saffron">{{ __('ui.licenceBacked') }}</x-badge>@endif
        @if ($applied)<x-badge tone="success">{{ __('ui.applied') }}</x-badge>@endif
        <x-demo-badge :show="$job->is_demo" />
    </div>
</article>
