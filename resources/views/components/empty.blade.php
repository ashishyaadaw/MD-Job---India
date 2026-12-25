@props(['title', 'hint' => null])
<div {{ $attributes->class('mx-4 rounded-2xl border border-dashed px-5 py-10 text-center') }}>
    <p class="text-[14px] font-semibold">{{ $title }}</p>
    @if ($hint)
        <p class="muted mt-1 text-[13px]">{{ $hint }}</p>
    @endif
    {{ $slot }}
</div>
