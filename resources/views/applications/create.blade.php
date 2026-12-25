<x-layouts.app :title="__('ui.confirmApply')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="$job->apply_mode === 'online' ? __('ui.confirmApply') : __('ui.recordInterest')" :subtitle="$job->title->get().' · '.$job->employerName()" :back="route('jobs.show', $job)" />
        <form method="POST" action="{{ route('jobs.apply.store', $job) }}" class="mx-4 space-y-4 rounded-3xl border surface p-4">
            @csrf
            @if ($job->is_demo)
                <x-alert tone="demo" icon="info">{{ __('portal.demoApplyNote') }}</x-alert>
            @endif
            @if ($job->apply_mode !== 'online')
                <x-alert tone="brand" icon="building">{{ $job->apply_mode === 'walkin' ? __('ui.interestExplainWalkin') : __('ui.interestExplainCentre') }}</x-alert>
                @if ($job->apply_mode === 'walkin' && $job->walkin_details)
                    <p class="text-[13px]"><span class="font-semibold">{{ __('ui.walkinDetails') }}:</span> {{ $job->walkin_details }}</p>
                @endif
            @endif
            <x-field :label="__('ui.coverNote')" name="cover_note"><textarea id="cover_note" name="cover_note" rows="4" maxlength="1000" class="input">{{ old('cover_note') }}</textarea></x-field>
            @if ($hasCv)
                <label class="flex items-start gap-2 text-[13px]">
                    <input type="checkbox" name="share_cv" value="1" @checked(old('share_cv', true)) class="mt-0.5 rounded">
                    <span>{{ __('ui.shareCv') }}<span class="muted block text-[12px]">{{ __('ui.cvPrivate') }}</span></span>
                </label>
            @else
                <x-alert tone="saffron" icon="file">{{ __('ui.noCvYet') }} <a href="{{ route('profile.edit') }}#cv" class="font-bold underline">{{ __('ui.uploadCv') }}</a></x-alert>
            @endif
            <p class="muted text-[12px]">{{ __('portal.applySharesWhat') }}</p>
            <x-alert tone="saffron">{{ __('ui.safetyBody') }}</x-alert>
            <x-button type="submit" full><x-icon name="send" :size="16" /> {{ $job->apply_mode === 'online' ? __('ui.confirmApply') : __('ui.recordInterest') }}</x-button>
        </form>
    </div>
</x-layouts.app>
