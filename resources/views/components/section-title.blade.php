@props(['title', 'action' => null, 'href' => null])
<div class="mb-2.5 flex items-baseline justify-between gap-3 px-4">
    <h2 class="text-[15px] font-bold tracking-tight">{{ $title }}</h2>
    @if ($action && $href)
        <a href="{{ $href }}" class="text-[13px] font-semibold text-brand-600 dark:text-brand-300">{{ $action }}</a>
    @endif
</div>
