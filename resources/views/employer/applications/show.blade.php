@php $job = $application->jobListing; @endphp
<x-layouts.app :title="__('ui.applicationsReceived')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="$applicant['name'] ?? '—'" :subtitle="$job->title->get().' · '.$job->reference" :back="route('employer.jobs.applications', $job)" />
        <div class="space-y-4 px-4">
            <div class="rounded-3xl border surface p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge :tone="\App\Support\Tone::applicationStatus($application->status)">{{ __('ui.status_'.$application->status) }}</x-badge>
                    <x-badge>{{ $application->type === 'online' ? __('ui.applyOnline') : __('ui.interestRecorded') }}</x-badge>
                </div>
                <dl class="mt-3 grid grid-cols-2 gap-3 text-[13px]">
                    <div><dt class="muted text-[11px] font-bold uppercase">{{ __('ui.headline') }}</dt><dd>{{ $applicant['headline'] ?: '—' }}</dd></div>
                    <div><dt class="muted text-[11px] font-bold uppercase">{{ __('ui.city') }}</dt><dd>{{ $applicant['city'] ?: '—' }}</dd></div>
                    <div><dt class="muted text-[11px] font-bold uppercase">{{ __('portal.qualification') }}</dt><dd>{{ $applicant['qualification'] ?: '—' }}</dd></div>
                    <div><dt class="muted text-[11px] font-bold uppercase">{{ __('portal.experienceYears') }}</dt><dd>{{ $applicant['experience_years'] ?? '—' }}</dd></div>
                    <div class="col-span-2"><dt class="muted text-[11px] font-bold uppercase">{{ __('ui.mobileNumber') }}</dt>
                        <dd>@if ($applicant['phone'])<a href="tel:{{ $applicant['phone'] }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ $applicant['phone'] }}</a>@else — @endif</dd></div>
                </dl>
                @if ($applicant['skills'])
                    <div class="mt-3 flex flex-wrap gap-1.5">
                        @foreach ($applicant['skills'] as $s)<x-badge tone="brand">{{ $s }}</x-badge>@endforeach
                    </div>
                @endif
                @if ($application->cover_note)
                    <div class="mt-3 rounded-xl bg-black/5 px-3 py-2.5 text-[13px] dark:bg-white/5">
                        <p class="muted mb-1 text-[11px] font-bold uppercase">{{ __('ui.coverNote') }}</p>
                        <p class="whitespace-pre-line">{{ $application->cover_note }}</p>
                    </div>
                @endif
                <div class="mt-3">
                    @if ($canDownloadCv)
                        <x-button variant="outline" :href="route('employer.applications.cv', $application)"><x-icon name="download" :size="16" /> {{ __('portal.downloadApplicantCv') }}</x-button>
                    @else
                        <p class="muted text-[12.5px]">{{ __('portal.cvNotSharedEmployer') }}</p>
                    @endif
                </div>
            </div>

            @can('updateStatus', $application)
                <form method="POST" action="{{ route('employer.applications.status', $application) }}" class="space-y-3 rounded-3xl border surface p-4">
                    @csrf @method('PATCH')
                    <h2 class="text-[15px] font-bold">{{ __('portal.updateStatus') }}</h2>
                    <x-field :label="__('ui.status')" name="status">
                        <select id="status" name="status" class="input">
                            @foreach ($statuses as $s)
                                <option value="{{ $s }}" @selected($application->status === $s)>{{ __('ui.status_'.$s) }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field :label="__('portal.internalNote')" name="note"><input id="note" name="note" maxlength="500" class="input"></x-field>
                    <x-button type="submit">{{ __('portal.save') }}</x-button>
                </form>
            @endcan

            <section class="rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('ui.statusHistory') }}</h2>
                <ol class="mt-3 space-y-2.5 border-l pl-4">
                    @foreach ($application->history as $h)
                        <li class="relative text-[13px]">
                            <span class="absolute -left-[21px] top-1.5 h-2.5 w-2.5 rounded-full bg-brand-600"></span>
                            <span class="font-semibold">{{ __('ui.status_'.$h->to_status) }}</span>
                            <span class="muted text-[12px]">· {{ fmt_datetime($h->created_at) }}</span>
                            @if ($h->note)<p class="muted text-[12px]">{{ $h->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>
        </div>
    </div>
</x-layouts.app>
