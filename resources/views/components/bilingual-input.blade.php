@props(['name', 'label', 'en' => '', 'hi' => '', 'textarea' => false, 'maxlength' => 160, 'required' => false])
{{-- One bilingual field: name[en] + name[hi]. At least one language is required when "required". --}}
<fieldset {{ $attributes->class('block') }}>
    <legend class="muted mb-1.5 block text-[12px] font-semibold uppercase tracking-wide">{{ $label }}@if ($required) <span class="text-red-600">*</span>@endif</legend>
    <div class="grid gap-2 sm:grid-cols-2">
        @foreach (['en' => 'English', 'hi' => 'हिन्दी'] as $lang => $langLabel)
            <label class="block">
                <span class="sr-only">{{ $label }} ({{ $langLabel }})</span>
                @if ($textarea)
                    <textarea name="{{ $name }}[{{ $lang }}]" rows="5" maxlength="{{ $maxlength }}" lang="{{ $lang }}" placeholder="{{ $langLabel }}" class="input">{{ $lang === 'en' ? $en : $hi }}</textarea>
                @else
                    <input name="{{ $name }}[{{ $lang }}]" value="{{ $lang === 'en' ? $en : $hi }}" maxlength="{{ $maxlength }}" lang="{{ $lang }}" placeholder="{{ $langLabel }}" class="input">
                @endif
            </label>
        @endforeach
    </div>
    @foreach ([$name, $name.'.en', $name.'.hi'] as $key)
        @error($key)<p class="mt-1 text-[12.5px] font-semibold text-red-600 dark:text-red-300" role="alert">{{ $message }}</p>@enderror
    @endforeach
</fieldset>
