@php
    $active = \App\Support\Nav::active();
    $currentScope = request()->routeIs('jobs.index') ? request('scope', 'local') : null;
    $currentService = request()->routeIs('services.show') ? request()->route('service') : null;
    $main = [
        ['home', 'navHome', 'home', route('home')],
        ['jobs', 'navJobs', 'briefcase', route('jobs.index')],
        ['services', 'navServices', 'grid', route('services.index')],
        ['profile', 'navProfile', 'user', route('profile.show')],
    ];
    $railItem = 'flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-left text-[13.5px] font-semibold transition';
    $on = 'bg-brand-500/12 text-brand-700 dark:text-brand-300';
    $off = 'muted hover:bg-black/5 dark:hover:bg-white/10';
@endphp
<aside class="sticky top-0 hidden h-dvh w-56 shrink-0 flex-col gap-5 overflow-y-auto py-5 lg:flex" aria-label="{{ __('ui.menu') }}">
    <a href="{{ route('home') }}" class="flex items-center gap-2 px-2">
        <x-logo :size="36" class="rounded-xl" />
        <span class="text-[15px] font-extrabold tracking-tight">{{ __('ui.appName') }}</span>
    </a>

    <nav>
        <ul class="space-y-0.5">
            @foreach ($main as [$key, $label, $icon, $href])
                <li>
                    <a href="{{ $href }}" class="{{ $railItem }} {{ $active === $key && ! $currentService ? $on : $off }}" @if ($active === $key) aria-current="page" @endif>
                        <x-icon :name="$icon" :size="17" class="shrink-0" />
                        <span class="min-w-0 flex-1 truncate">{{ __('ui.'.$label) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    @include('partials.compose-trigger', ['variant' => 'rail'])

    <div>
        <p class="muted mb-1 px-3 text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.navJobs') }}</p>
        <ul class="space-y-0.5">
            @foreach (\App\Support\Nav::scopes() as $key => $scope)
                <li>
                    <a href="{{ route('jobs.index', ['scope' => $key]) }}" class="{{ $railItem }} {{ $currentScope === $key ? $on : $off }}">
                        <x-icon :name="$scope['icon']" :size="17" class="shrink-0" />
                        <span class="min-w-0 flex-1 truncate">{{ __('ui.'.$scope['label']) }}</span>
                        <span class="text-[11px] opacity-70">{{ $shell['scopeCounts'][$key] ?? 0 }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>

    <div>
        <p class="muted mb-1 px-3 text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.servicesTitle') }}</p>
        <ul class="space-y-0.5">
            @foreach (\App\Support\Nav::services() as $key => $svc)
                <li>
                    <a href="{{ route('services.show', $key) }}" class="{{ $railItem }} {{ $currentService === $key ? $on : $off }}">
                        <x-icon :name="$svc['icon']" :size="17" class="shrink-0" />
                        <span class="min-w-0 flex-1 truncate">{{ __('ui.'.$svc['label']) }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
</aside>
