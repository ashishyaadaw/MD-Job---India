@props(['name' => '?', 'tone' => 'brand', 'size' => 40])
@php
    $initials = collect(preg_split('/\s+/u', trim((string) $name)))->filter()->take(2)
        ->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
@endphp
<div {{ $attributes->class(['grid shrink-0 place-items-center rounded-full bg-gradient-to-br font-bold text-white', \App\Support\Tone::avatar($tone)]) }}
     style="width: {{ $size }}px; height: {{ $size }}px; font-size: {{ round($size * 0.36) }}px" aria-hidden="true">{{ mb_strtoupper($initials ?: '?') }}</div>
