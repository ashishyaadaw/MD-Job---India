<x-layouts.admin :title="$title.' · '.($record->exists ? 'Edit' : 'New')">
    <form method="POST" action="{{ $record->exists ? route($prefix.'.update', $record->getKey()) : route($prefix.'.store') }}" class="space-y-4 rounded-2xl border surface p-4">
        @csrf
        @if ($record->exists) @method('PUT') @endif
        @if ($record->is_demo ?? false)
            <x-alert tone="demo" icon="info">This is a sample (demo) record. It is shown publicly with a “Sample” label.</x-alert>
        @endif

        @foreach ($fields as $name => $f)
            @php
                $value = $record->getAttribute($name);
            @endphp
            @switch($f['type'])
                @case('loc')
                    <x-bilingual-input :name="$name" :label="$f['label']" :required="! empty($f['required'])" :maxlength="$f['max'] ?? 255"
                        :en="old($name.'.en', $value?->has('en') ? $value->get('en') : '')" :hi="old($name.'.hi', $value?->has('hi') ? $value->get('hi') : '')" :textarea="($f['max'] ?? 0) > 300" />
                    @break
                @case('loclist')
                    <fieldset>
                        <legend class="muted mb-1.5 text-[12px] font-semibold uppercase tracking-wide">{{ $f['label'] }}</legend>
                        <div class="grid gap-2 sm:grid-cols-2">
                            @foreach (['en' => 'English', 'hi' => 'हिन्दी'] as $lang => $langLabel)
                                <textarea name="{{ $name }}[{{ $lang }}]" rows="4" lang="{{ $lang }}" placeholder="{{ $langLabel }} — one per line" class="input">{{ old($name.'.'.$lang, collect($value ?? [])->map(fn ($l) => $l->has($lang) ? $l->get($lang) : '')->implode("\n")) }}</textarea>
                            @endforeach
                        </div>
                        <p class="muted mt-1 text-[12px]">Line N in English pairs with line N in Hindi.</p>
                    </fieldset>
                    @break
                @case('bool')
                    <label class="flex items-center gap-2 text-[13px]">
                        <input type="hidden" name="{{ $name }}" value="0">
                        <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $value ?? ($record->exists ? false : true))) class="rounded"> {{ $f['label'] }}
                    </label>
                    @break
                @case('select')
                    <x-field :label="$f['label']" :name="$name">
                        <select id="{{ $name }}" name="{{ $name }}" class="input">
                            @foreach ($f['options'] as $k => $label)<option value="{{ $k }}" @selected(old($name, $value) == $k)>{{ $label }}</option>@endforeach
                        </select>
                    </x-field>
                    @break
                @case('textarea')
                    <x-field :label="$f['label']" :name="$name"><textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="{{ $f['max'] ?? 2000 }}" class="input">{{ old($name, $value) }}</textarea></x-field>
                    @break
                @case('date')
                    <x-field :label="$f['label']" :name="$name"><input id="{{ $name }}" name="{{ $name }}" type="date" value="{{ old($name, $value?->format('Y-m-d')) }}" class="input" @required(! empty($f['required']))></x-field>
                    @break
                @default
                    <x-field :label="$f['label']" :name="$name">
                        <input id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $value) }}" class="input" @required(! empty($f['required']))
                               type="{{ match ($f['type']) { 'email' => 'email', 'url' => 'url', 'number' => 'number', 'decimal' => 'number', default => 'text' } }}"
                               @if ($f['type'] === 'decimal') step="0.1" @endif @if (isset($f['max']) && in_array($f['type'], ['text', 'url'])) maxlength="{{ $f['max'] }}" @endif>
                    </x-field>
            @endswitch
        @endforeach

        @if ($record->isFillable('last_checked_at'))
            <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="_mark_checked" value="1" class="rounded"> Mark as checked against the source today
                @if ($record->last_checked_at)<span class="muted">(last: {{ fmt_date($record->last_checked_at) }})</span>@endif
            </label>
        @endif

        <div class="flex gap-2">
            <x-button type="submit">Save</x-button>
            <x-button variant="outline" :href="route($prefix.'.index')">Cancel</x-button>
        </div>
    </form>
</x-layouts.admin>
