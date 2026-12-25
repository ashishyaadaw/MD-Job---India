@props(['label', 'name' => null, 'hint' => null, 'for' => null])
<div {{ $attributes->class('block') }}>
    <label @if ($for || $name) for="{{ $for ?? $name }}" @endif class="muted mb-1.5 block text-[12px] font-semibold uppercase tracking-wide">{{ $label }}</label>
    {{ $slot }}
    @if ($hint)
        <p class="muted mt-1 text-[12px]">{{ $hint }}</p>
    @endif
    @if ($name)
        @error($name)
            <p class="mt-1 text-[12.5px] font-semibold text-red-600 dark:text-red-300" role="alert">{{ $message }}</p>
        @enderror
    @endif
</div>
