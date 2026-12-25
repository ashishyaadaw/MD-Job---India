@php
    $active = \App\Support\Nav::active();
    $tabs = [
        ['home', 'navHome', 'home', route('home')],
        ['jobs', 'navJobs', 'briefcase', route('jobs.index')],
        ['post', 'navPost', 'plus', null],
        ['services', 'navServices', 'grid', route('services.index')],
        ['profile', 'navProfile', 'user', route('profile.show')],
    ];
@endphp
<nav class="fixed inset-x-0 bottom-0 z-40 lg:hidden" aria-label="{{ __('ui.menu') }}">
    <div class="mx-auto max-w-[620px] border-t surface px-2 pb-[max(env(safe-area-inset-bottom),0.4rem)] pt-1.5 shadow-[0_-6px_24px_rgba(0,0,0,0.07)]">
        <ul class="flex items-end justify-around">
            @foreach ($tabs as [$key, $label, $icon, $href])
                @if ($key === 'post')
                    <li class="-mt-7">
                        @include('partials.compose-trigger', ['variant' => 'fab'])
                    </li>
                @else
                    <li class="flex-1">
                        <a href="{{ $href }}" @if ($active === $key) aria-current="page" @endif
                           class="flex w-full flex-col items-center gap-0.5 rounded-xl py-1.5 text-[10.5px] font-semibold transition {{ $active === $key ? 'text-brand-600 dark:text-brand-300' : 'muted hover:text-[var(--text)]' }}">
                            <x-icon :name="$icon" :size="21" />
                            {{ __('ui.'.$label) }}
                        </a>
                    </li>
                @endif
            @endforeach
        </ul>
    </div>
</nav>
