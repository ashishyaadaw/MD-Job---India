@props(['tone' => 'neutral'])
@php
    $tones = [
        'neutral' => 'bg-black/5 text-[var(--text-muted)] dark:bg-white/10',
        'brand' => 'bg-brand-500/12 text-brand-600 dark:text-brand-300',
        'saffron' => 'bg-saffron-500/14 text-saffron-700 dark:text-saffron-300',
        'danger' => 'bg-red-500/12 text-red-600 dark:text-red-300',
        'success' => 'bg-emerald-500/14 text-emerald-700 dark:text-emerald-300',
        'demo' => 'bg-violet-500/14 text-violet-700 dark:text-violet-300',
    ];
@endphp
<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold', $tones[$tone] ?? $tones['neutral']]) }}>{{ $slot }}</span>
