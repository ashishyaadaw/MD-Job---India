@php $scopes = \App\Support\Nav::scopes(); @endphp
<div class="animate-fade-up pb-6">
    <div class="sticky top-[104px] z-20 border-b page-bg px-4 py-3">
        <div class="grid grid-cols-4 gap-1.5" role="tablist" aria-label="{{ __('ui.navJobs') }}">
            @foreach ($scopes as $key => $s)
                <button type="button" role="tab" wire:click="setScope('{{ $key }}')" aria-selected="{{ $scope === $key ? 'true' : 'false' }}"
                        class="flex flex-col items-center gap-1 rounded-xl border px-1 py-2 text-[11px] font-bold transition {{ $scope === $key ? 'border-brand-600 bg-brand-600 text-white shadow-sm' : 'surface muted hover:border-brand-400' }}">
                    <x-icon :name="$s['icon']" :size="17" />
                    <span class="text-center leading-tight">{{ __('ui.'.$s['label']) }}</span>
                </button>
            @endforeach
        </div>
        <p class="muted mt-2 text-[12px]">{{ __('ui.'.$scopes[$scope]['desc']) }}</p>
    </div>

    @if ($scope === 'country' && $countries)
        <div class="hide-scrollbar flex gap-2 overflow-x-auto px-4 py-3">
            <x-chip :active="$country === ''" wire:click="$set('country', '')">🌐 {{ __('ui.allCategories') }}</x-chip>
            @foreach ($countries as $code)
                @php $c = config('mdjob.countries.'.$code); @endphp
                <x-chip :active="$country === $code" wire:click="$set('country', '{{ $code }}')">{{ $c['flag'] ?? '' }} {{ \App\Support\Loc::make($c ?? $code) }}</x-chip>
            @endforeach
        </div>
    @endif

    @if ($scope === 'centre')
        <div class="hide-scrollbar flex gap-2 overflow-x-auto px-4 py-3">
            <x-chip :active="$centre === ''" wire:click="$set('centre', '')">{{ __('ui.allCategories') }}</x-chip>
            @foreach ($centres as $c)
                <x-chip :active="$centre === (string) $c->id" wire:click="$set('centre', '{{ $c->id }}')">{{ $c->chipLabel() }}</x-chip>
            @endforeach
        </div>
    @endif

    @if ($categories->isNotEmpty())
        <div class="hide-scrollbar flex gap-2 overflow-x-auto px-4 pb-1 pt-3">
            <x-chip :active="$category === ''" wire:click="$set('category', '')">{{ __('ui.allCategories') }}</x-chip>
            @foreach ($categories as $cat)
                <x-chip :active="$category === $cat->key" wire:click="$set('category', '{{ $cat->key }}')">{{ $cat->icon }} {{ $cat->name }}</x-chip>
            @endforeach
        </div>
    @endif

    @if ($q !== '')
        <div class="flex items-center gap-2 px-4 pt-3">
            <p class="text-[13px] font-semibold">{{ __('ui.searchFor', ['q' => $q]) }}</p>
            <button type="button" wire:click="clearSearch" class="text-[12.5px] font-semibold text-brand-600 dark:text-brand-300">{{ __('ui.clearSearch') }}</button>
        </div>
    @endif

    <div class="flex items-center justify-between gap-3 px-4 py-3">
        <p class="muted text-[12.5px] font-semibold" aria-live="polite">{{ fmt_num($jobs->total()) }} {{ __('ui.jobsFound') }}</p>
        <div class="flex gap-1 rounded-full border p-0.5 text-[11.5px] font-semibold" role="group" aria-label="{{ __('ui.filters') }}">
            @foreach (['recent' => 'sortRecent', 'near' => 'sortNearest', 'salary' => 'sortSalary'] as $key => $label)
                <button type="button" wire:click="$set('sort', '{{ $key }}')" aria-pressed="{{ $sort === $key ? 'true' : 'false' }}"
                        class="rounded-full px-2.5 py-1 transition {{ $sort === $key ? 'bg-brand-600 text-white' : 'muted' }}">{{ __('ui.'.$label) }}</button>
            @endforeach
        </div>
    </div>

    @if ($activeCentre)
        <div class="mx-4 mb-3 rounded-2xl border border-brand-500/30 bg-brand-500/8 px-4 py-3">
            <p class="text-[13.5px] font-bold">{{ $activeCentre->name }} <x-demo-badge :show="$activeCentre->is_demo" /></p>
            <p class="muted mt-0.5 text-[12px]">{{ __('ui.centerCode') }} {{ $activeCentre->code }} · {{ $activeCentre->timings }}</p>
            <p class="muted text-[12px]">{{ $activeCentre->address }} · {{ $activeCentre->phone }}</p>
        </div>
    @endif

    <div wire:loading.delay class="px-4 pb-2 text-[12px] muted" role="status">{{ __('ui.loading') }}</div>

    <div wire:loading.delay.class="opacity-60" class="transition-opacity">
        @if ($jobs->isEmpty())
            <x-empty :title="__('ui.noResults')" :hint="__('ui.noResultsHint')" />
        @else
            <div class="space-y-2.5 px-4">
                @foreach ($jobs as $job)
                    <x-job-card :job="$job" wire:key="job-{{ $job->id }}" />
                @endforeach
            </div>
            @if ($jobs->hasPages())
                <nav class="mt-4 flex items-center justify-between px-4" aria-label="Pagination">
                    <button type="button" wire:click="previousPage" @disabled($jobs->onFirstPage())
                            class="rounded-xl border surface px-4 py-2 text-[13px] font-semibold disabled:opacity-40">{{ __('ui.previous') }}</button>
                    <span class="muted text-[12px]">{{ $jobs->currentPage() }} / {{ $jobs->lastPage() }}</span>
                    <button type="button" wire:click="nextPage" @disabled(! $jobs->hasMorePages())
                            class="rounded-xl border surface px-4 py-2 text-[13px] font-semibold disabled:opacity-40">{{ __('ui.next') }}</button>
                </nav>
            @endif
        @endif
    </div>
</div>
