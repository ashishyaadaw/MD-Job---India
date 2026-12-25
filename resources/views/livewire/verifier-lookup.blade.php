<div class="space-y-4 px-4 pb-8">
    <p class="muted text-[13px] leading-relaxed">{{ __('ui.verifierIntro') }}</p>

    <div class="rounded-2xl border surface p-4">
        <form wire:submit="check">
            <label for="verifier-ref" class="sr-only">{{ __('ui.verifyNow') }}</label>
            <input id="verifier-ref" wire:model="reference" maxlength="120" placeholder="{{ __('ui.verifierPlaceholder') }}" class="input" autocomplete="off">
            @error('reference')<p class="mt-1 text-[12.5px] font-semibold text-red-600 dark:text-red-300" role="alert">{{ $message }}</p>@enderror
            <x-button type="submit" full class="mt-3" wire:loading.attr="disabled" wire:target="check">
                <x-icon name="shield" :size="17" />
                <span wire:loading.remove wire:target="check">{{ __('ui.verifyNow') }}</span>
                <span wire:loading wire:target="check">{{ __('ui.verifying') }}</span>
            </x-button>
        </form>

        @if (! empty($samples) && count($samples))
            <p class="muted mt-3 text-[11.5px] font-bold uppercase tracking-wide">{{ __('ui.sampleIdsNote') }}</p>
            <div class="mt-1.5 flex flex-wrap gap-1.5">
                @foreach ($samples as $id)
                    <button type="button" wire:click="useSample(@js($id))" class="max-w-full truncate rounded-full border px-2.5 py-1 text-[11px] font-medium muted transition hover:border-brand-400">{{ $id }}</button>
                @endforeach
            </div>
        @endif
        <p class="muted mt-3 text-[11.5px] leading-relaxed">{{ __('ui.verifierSourceNote') }}</p>
    </div>

    <div aria-live="polite">
        @if ($result)
            @php
                $tone = ['verified' => 'border-emerald-500/40 bg-emerald-500/8', 'expired' => 'border-saffron-500/40 bg-saffron-500/8', 'flagged' => 'border-red-500/40 bg-red-500/8'][$result['status']];
                $headline = ['verified' => __('ui.resultVerified'), 'expired' => __('ui.resultExpired'), 'flagged' => __('ui.resultFlagged')][$result['status']];
            @endphp
            <div class="rounded-2xl border p-4 {{ $tone }}">
                <div class="flex items-center gap-2">
                    @if ($result['status'] === 'verified')
                        <span class="grid h-6 w-6 place-items-center rounded-full bg-emerald-600 text-white"><x-icon name="check" :size="14" :stroke="3" /></span>
                    @else
                        <x-icon name="warning" :size="20" class="{{ $result['status'] === 'expired' ? 'text-saffron-600 dark:text-saffron-300' : 'text-red-600 dark:text-red-300' }}" />
                    @endif
                    <p class="text-[14px] font-bold">{{ $headline }}</p>
                    <x-demo-badge :show="$result['demo']" />
                </div>
                <p class="mt-2.5 text-[15px] font-bold">{{ $result['name'] }}</p>
                <p class="muted mt-0.5 break-all text-[12px]">{{ __('ui.reference') }}: {{ $result['reference'] }}</p>
                @if ($result['note'])<p class="mt-2 text-[13px] leading-relaxed">{{ $result['note'] }}</p>@endif
                <div class="mt-3 flex flex-wrap gap-1.5">
                    <x-badge>{{ $result['kind'] }}</x-badge>
                    <x-badge>{{ __('ui.issued') }}: {{ $result['issued'] }}</x-badge>
                    <x-badge>{{ __('ui.validTill') }}: {{ $result['valid'] }}</x-badge>
                    @if ($result['checked'])<x-badge>{{ __('ui.lastChecked') }}: {{ $result['checked'] }}</x-badge>@endif
                </div>
                @if ($result['source'])<p class="muted mt-2 text-[11.5px]">{{ __('ui.source') }}: {{ $result['source'] }}</p>@endif
                @if ($result['demo'])<p class="mt-2 text-[11.5px] font-semibold text-violet-700 dark:text-violet-300">{{ __('ui.demoRecordNote') }}</p>@endif
            </div>
        @elseif ($searched)
            <div class="rounded-2xl border border-red-500/40 bg-red-500/8 p-4">
                <div class="flex items-center gap-2 text-red-600 dark:text-red-300">
                    <x-icon name="warning" :size="18" /><p class="text-[14px] font-bold">{{ __('ui.resultNotFound') }}</p>
                </div>
                <p class="muted mt-1.5 text-[12.5px] leading-relaxed">{{ __('ui.resultNotFoundDesc') }}</p>
                <p class="muted mt-2 break-all text-[11.5px]">“{{ $reference }}”</p>
            </div>
        @endif
    </div>
</div>
