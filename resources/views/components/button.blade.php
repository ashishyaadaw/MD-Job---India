@props(['variant' => 'primary', 'full' => false, 'href' => null, 'type' => 'button'])
@php
    $variants = [
        'primary' => 'bg-brand-600 text-white hover:bg-brand-700 disabled:bg-brand-600/50 shadow-sm',
        'outline' => 'border surface hover:border-brand-500',
        'ghost' => 'hover:bg-black/5 dark:hover:bg-white/10',
        'danger' => 'bg-red-600 text-white hover:bg-red-700',
        'danger-outline' => 'border text-red-600 hover:bg-red-500/10 dark:text-red-300',
    ];
    $classes = 'inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-[14px] font-semibold transition disabled:cursor-not-allowed disabled:opacity-60 '
        .($variants[$variant] ?? $variants['primary']).($full ? ' w-full' : '');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
