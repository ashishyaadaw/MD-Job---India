@props(['title', 'back' => null, 'subtitle' => null])
<div class="flex items-center gap-2 px-3 py-3">
    @if ($back)
        <a href="{{ $back }}" class="rounded-xl p-2 muted transition hover:bg-black/5 dark:hover:bg-white/10" aria-label="{{ __('ui.back') }}">
            <x-icon name="chevron-left" :size="20" />
        </a>
    @endif
    <div class="min-w-0">
        <h1 class="text-[17px] font-extrabold tracking-tight">{{ $title }}</h1>
        @if ($subtitle)
            <p class="muted text-[12.5px]">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="ml-auto">{{ $actions }}</div>
    @endisset
</div>
