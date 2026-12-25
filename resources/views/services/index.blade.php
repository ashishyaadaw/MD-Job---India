<x-layouts.app :title="__('ui.servicesTitle')">
    <div class="animate-fade-up space-y-3 px-4 py-4 pb-8">
        <div>
            <h1 class="text-[19px] font-extrabold tracking-tight">{{ __('ui.servicesTitle') }}</h1>
            <p class="muted text-[13px]">{{ __('ui.servicesSubtitle') }}</p>
        </div>
        @foreach (\App\Support\Nav::services() as $key => $svc)
            <a href="{{ route('services.show', $key) }}" class="flex w-full items-center gap-3.5 rounded-2xl border surface p-4 text-left transition hover:border-brand-400">
                <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-gradient-to-br {{ $svc['tone'] }} text-white"><x-icon :name="$svc['icon']" :size="23" /></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-[14.5px] font-bold">{{ __('ui.'.$svc['label']) }}</span>
                    <span class="muted mt-0.5 block text-[12.5px] leading-snug">{{ __('ui.'.$svc['desc']) }}</span>
                </span>
                <x-icon name="chevron-right" :size="18" class="shrink-0 muted" />
            </a>
        @endforeach
    </div>
</x-layouts.app>
