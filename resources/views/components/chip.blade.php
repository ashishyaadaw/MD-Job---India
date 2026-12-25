@props(['active' => false, 'href' => null])
@php
    $classes = 'shrink-0 rounded-full border px-3.5 py-1.5 text-[13px] font-medium transition '
        .($active ? 'border-brand-600 bg-brand-600 text-white shadow-sm' : 'surface hover:border-brand-400');
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }} @if ($active) aria-current="true" @endif>{{ $slot }}</a>
@else
    <button type="button" {{ $attributes->class($classes) }} aria-pressed="{{ $active ? 'true' : 'false' }}">{{ $slot }}</button>
@endif
