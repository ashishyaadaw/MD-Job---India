<div class="space-y-4 px-4 pb-8">
    <p class="muted text-[13px] leading-relaxed">{{ __('ui.cvIntro') }}</p>

    @if (! $user)
        <x-card class="text-center">
            <p class="text-[13.5px] font-semibold">{{ __('ui.signInToContinue') }}</p>
            <x-button class="mt-3" :href="route('login')">{{ __('ui.signIn') }}</x-button>
        </x-card>
    @elseif (! $isSeeker)
        <x-alert>{{ __('ui.seekerOnly') }}</x-alert>
    @else
        <div class="rounded-2xl border surface p-4">
            <form wire:submit="addSkill">
                <x-field :label="__('ui.yourSkills')" name="draft">
                    <input id="draft" wire:model="draft" maxlength="60" placeholder="{{ __('ui.addSkill') }}" class="input" autocomplete="off">
                </x-field>
            </form>

            @if ($skills->isNotEmpty())
                <div class="mt-3 flex flex-wrap gap-1.5">
                    @foreach ($skills as $s)
                        <button type="button" wire:click="removeSkill({{ $s->id }})" wire:key="skill-{{ $s->id }}" aria-label="{{ __('ui.removeImage') }} {{ $s->name }}"
                                class="inline-flex items-center gap-1.5 rounded-full bg-brand-500/12 px-3 py-1.5 text-[12px] font-semibold text-brand-700 dark:text-brand-300">
                            {{ $s->name }} <span aria-hidden="true" class="opacity-60">✕</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <a href="{{ route('profile.edit') }}#cv" class="mt-4 flex items-center gap-3 rounded-xl border border-dashed px-3.5 py-3 transition hover:border-brand-400">
                <x-icon name="doc" :size="20" class="muted" />
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-[13px] font-semibold">{{ $cv ? $cv->original_name : __('ui.uploadCv') }}</span>
                    <span class="muted block text-[11.5px]">{{ $cv ? __('ui.cvAttached') : __('ui.cvPrivate') }}</span>
                </span>
            </a>

            <x-button full class="mt-4" wire:click="run" wire:loading.attr="disabled" wire:target="run">
                <x-icon name="sparkle" :size="17" />
                <span wire:loading.remove wire:target="run">{{ __('ui.runMatch') }}</span>
                <span wire:loading wire:target="run">{{ __('ui.matching') }}</span>
            </x-button>
            @if ($skills->isEmpty())
                <p class="muted mt-2 text-center text-[12px]">{{ __('ui.addSkillsFirst') }}</p>
            @endif
            <p class="muted mt-3 text-[11.5px] leading-relaxed">{{ __('ui.matchFormula') }}</p>
        </div>

        @if (is_array($results) && count($results) === 0)
            <x-empty :title="__('ui.noResults')" :hint="__('ui.noResultsHint')" class="mx-0" />
        @endif

        @if ($results)
            <div class="space-y-2.5">
                @foreach ($results as $r)
                    @php $strong = $r['score'] >= $threshold; @endphp
                    <a href="{{ route('jobs.show', $r['job']) }}" wire:key="match-{{ $r['job'] }}" class="block rounded-2xl border surface p-3.5 transition hover:border-brand-400">
                        <div class="flex items-start gap-3">
                            <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand-500/10 text-[17px]" aria-hidden="true">{{ $r['icon'] }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[14px] font-bold">{{ $r['title'] }}</p>
                                <p class="muted truncate text-[12px]">{{ $r['employer'] }} · {{ $r['city'] }}</p>
                            </div>
                            <div class="shrink-0 text-right">
                                <p class="text-[18px] font-black leading-none {{ $strong ? 'text-emerald-600 dark:text-emerald-400' : 'text-saffron-600 dark:text-saffron-300' }}">{{ $r['score'] }}%</p>
                                <p class="muted text-[10.5px] font-bold uppercase">{{ __('ui.matchScore') }}</p>
                            </div>
                        </div>
                        <div class="mt-2.5 h-1.5 overflow-hidden rounded-full bg-black/8 dark:bg-white/10" role="progressbar" aria-valuenow="{{ $r['score'] }}" aria-valuemin="0" aria-valuemax="100">
                            <div class="h-full rounded-full {{ $strong ? 'bg-emerald-500' : 'bg-saffron-500' }}" style="width: {{ $r['score'] }}%"></div>
                        </div>
                        <div class="mt-2.5 flex flex-wrap gap-1.5">
                            <x-badge :tone="$strong ? 'success' : 'saffron'">{{ $strong ? __('ui.strongMatch') : __('ui.partialMatch') }}</x-badge>
                            @foreach (array_slice($r['matched'], 0, 3) as $m)<x-badge tone="brand">{{ __('ui.matchedOn') }}: {{ $m }}</x-badge>@endforeach
                            @foreach (array_slice($r['missing'], 0, 2) as $m)<x-badge>{{ __('ui.missing') }}: {{ $m }}</x-badge>@endforeach
                            <x-demo-badge :show="$r['demo']" />
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    @endif
</div>
