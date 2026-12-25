@props(['tone' => 'saffron', 'icon' => 'warning'])
@php
    $tones = [
        'saffron' => 'border-saffron-500/35 bg-saffron-500/8',
        'danger' => 'border-red-500/40 bg-red-500/8',
        'success' => 'border-emerald-500/40 bg-emerald-500/8',
        'brand' => 'border-brand-500/30 bg-brand-500/8',
        'demo' => 'border-violet-500/35 bg-violet-500/8',
    ];
    $iconTones = [
        'saffron' => 'text-saffron-600 dark:text-saffron-300',
        'danger' => 'text-red-600 dark:text-red-300',
        'success' => 'text-emerald-600 dark:text-emerald-300',
        'brand' => 'text-brand-600 dark:text-brand-300',
        'demo' => 'text-violet-600 dark:text-violet-300',
    ];
@endphp
<div {{ $attributes->class(['flex items-start gap-2.5 rounded-2xl border px-3.5 py-3 text-[12.5px] leading-relaxed', $tones[$tone] ?? $tones['saffron']]) }}>
    <x-icon :name="$icon" :size="17" class="mt-0.5 shrink-0 {{ $iconTones[$tone] ?? '' }}" />
    <div class="min-w-0 flex-1">{{ $slot }}</div>
</div>
