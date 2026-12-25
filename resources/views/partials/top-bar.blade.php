@php
    $onJobs = request()->routeIs('jobs.index');
@endphp
<header class="sticky top-0 z-30 border-b page-bg">
    <div class="flex items-center gap-2 px-3 py-2.5">
        <button type="button" x-on:click="drawer = true" aria-label="{{ __('ui.menu') }}" aria-controls="mobile-drawer" x-bind:aria-expanded="drawer"
                class="rounded-xl p-2 transition hover:bg-black/5 lg:hidden dark:hover:bg-white/10">
            <x-icon name="menu" :size="22" />
        </button>

        <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-2">
            <x-logo :size="32" class="shrink-0 rounded-xl" />
            <span class="truncate text-[15px] font-extrabold tracking-tight">{{ __('ui.appName') }}</span>
        </a>

        <div class="ml-auto flex items-center gap-1">
            <form method="POST" action="{{ route('locale.update') }}" class="flex overflow-hidden rounded-full border text-[11px] font-bold" aria-label="{{ __('ui.language') }}">
                @csrf
                @foreach (['en' => 'ENG', 'hi' => 'हिं'] as $code => $label)
                    <button type="submit" name="lang" value="{{ $code }}" aria-pressed="{{ app()->getLocale() === $code ? 'true' : 'false' }}"
                            lang="{{ $code }}"
                            class="px-2.5 py-1.5 transition {{ app()->getLocale() === $code ? 'bg-brand-600 text-white' : 'muted hover:bg-black/5 dark:hover:bg-white/10' }}">{{ $label }}</button>
                @endforeach
            </form>

            <button type="button" x-on:click="$store.theme.toggle()" aria-label="{{ __('ui.theme') }}"
                    class="rounded-xl p-2 muted transition hover:bg-black/5 dark:hover:bg-white/10">
                <x-icon name="moon" :size="19" x-show="!$store.theme.dark" />
                <x-icon name="sun" :size="19" x-show="$store.theme.dark" x-cloak />
            </button>

            @auth
                <a href="{{ route('profile.show') }}" aria-label="{{ __('ui.profileTitle') }}"
                   class="grid h-8 w-8 place-items-center rounded-full bg-gradient-to-br from-brand-500 to-brand-700 text-[12px] font-bold text-white">
                    {{ auth()->user()->initial() }}
                </a>
            @else
                <a href="{{ route('login') }}" class="ml-1 flex items-center gap-1.5 rounded-full bg-brand-600 px-3 py-1.5 text-[12.5px] font-semibold text-white transition hover:bg-brand-700">
                    <x-icon name="user" :size="15" /> {{ __('ui.signIn') }}
                </a>
            @endauth
        </div>
    </div>

    <div class="px-3 pb-2.5">
        <form method="GET" action="{{ route('jobs.index') }}" role="search"
              class="flex items-center gap-2 rounded-2xl border surface px-3 py-2 focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/15">
            <x-icon name="search" :size="17" class="shrink-0 muted" />
            <input type="hidden" name="scope" value="{{ $onJobs ? request('scope', 'national') : 'national' }}">
            <input type="search" name="q" value="{{ $onJobs ? request('q') : '' }}" maxlength="100" placeholder="{{ __('ui.searchPlaceholder') }}"
                   aria-label="{{ __('ui.search') }}" class="w-full bg-transparent text-[14px] outline-none placeholder:text-[var(--text-muted)]">
        </form>
    </div>
</header>
