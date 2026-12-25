@php
    $user = auth()->user();
    $maxBytes = config('mdjob.uploads.post_image_max_kb') * 1024;
    $maxImages = (int) config('mdjob.uploads.gallery_max_images');
    $videoMaxBytes = config('mdjob.video.max_upload_kb') * 1024;
    $videoMaxSeconds = (int) config('mdjob.video.max_duration_seconds');
    $kinds = ['image' => ['postTypeImage', 'image'], 'gallery' => ['postTypeGallery', 'gallery']];
    if ($videoEnabled) {
        $kinds['video'] = ['postTypeVideo', 'video'];
    }
    $kinds['text'] = ['postTypeText', 'text'];
@endphp
<x-layouts.app :title="__('ui.createPost')">
    <x-page-header :title="__('ui.createPost')" :subtitle="(string) $user->employerProfile?->organization_name" :back="route('post.index')" />

    <form method="POST" action="{{ route('employer.posts.store') }}" enctype="multipart/form-data" class="space-y-4 px-4 pb-8"
          x-data="{ kind: @js(old('kind', 'image')), lang: @js(old('source_lang', app()->getLocale())), busy: false }"
          x-on:submit="busy = true">
        @csrf
        <input type="hidden" name="kind" x-bind:value="kind">
        <input type="hidden" name="source_lang" x-bind:value="lang">

        @if ($requiresReview)
            <x-alert tone="brand" icon="clock">{{ __('ui.postPending') }}</x-alert>
        @endif

        <div class="grid grid-cols-2 gap-2 {{ count($kinds) === 4 ? 'sm:grid-cols-4' : 'sm:grid-cols-3' }}" role="radiogroup" aria-label="{{ __('ui.createPost') }}">
            @foreach ($kinds as $key => [$label, $icon])
                <button type="button" role="radio" x-on:click="kind = '{{ $key }}'" x-bind:aria-checked="kind === '{{ $key }}'"
                        class="flex items-center gap-2 rounded-xl border px-3.5 py-3 text-[13px] font-bold transition"
                        x-bind:class="kind === '{{ $key }}' ? 'border-brand-600 bg-brand-600 text-white' : 'muted hover:border-brand-400'">
                    <x-icon :name="$icon" :size="18" /> {{ __('ui.'.$label) }}
                </button>
            @endforeach
        </div>

        <div class="flex items-center justify-between rounded-xl border px-3.5 py-2.5">
            <span class="text-[12.5px] font-semibold">{{ __('ui.postLanguage') }}</span>
            <div class="flex overflow-hidden rounded-full border text-[11px] font-bold">
                @foreach (['en' => 'ENG', 'hi' => 'हिं'] as $code => $label)
                    <button type="button" x-on:click="lang = '{{ $code }}'" x-bind:aria-pressed="lang === '{{ $code }}'"
                            class="px-3 py-1.5 transition" x-bind:class="lang === '{{ $code }}' ? 'bg-brand-600 text-white' : 'muted'">{{ $label }}</button>
                @endforeach
            </div>
        </div>

        {{-- Image + details --}}
        <div x-show="kind === 'image'" class="space-y-3" x-data="imagePicker({{ $maxBytes }}, @js(__('ui.imageHint')))">
            <template x-if="preview">
                <div class="overflow-hidden rounded-xl border">
                    <img x-bind:src="preview" alt="{{ __('ui.preview') }}" class="max-h-64 w-full object-cover">
                    <div class="flex gap-2 border-t p-2">
                        <button type="button" x-on:click="$refs.file.click()" class="flex-1 rounded-lg border px-3 py-2 text-center text-[12.5px] font-semibold transition hover:border-brand-400">{{ __('ui.changeImage') }}</button>
                        <button type="button" x-on:click="clear()" class="rounded-lg border px-3 py-2 text-[12.5px] font-semibold text-red-600 transition hover:bg-red-500/10">{{ __('ui.removeImage') }}</button>
                    </div>
                </div>
            </template>
            <label x-show="!preview" class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-dashed px-4 py-8 text-center transition hover:border-brand-400">
                <x-icon name="image" :size="26" class="muted" />
                <span class="text-[13.5px] font-bold">{{ __('ui.uploadImage') }}</span>
                <span class="muted text-[12px]">{{ __('ui.imageHint') }}</span>
                <input x-ref="file" type="file" name="image" accept="image/png,image/jpeg,image/webp" class="sr-only" x-on:change="pick($event)">
            </label>
            <p x-show="error" x-text="error" class="text-[12.5px] font-semibold text-red-600" role="alert"></p>
            @error('image')<p class="text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror

        </div>

        {{-- Multiple images + details --}}
        <div x-show="kind === 'gallery'" x-cloak class="space-y-3" x-data="galleryPicker({{ $maxImages }}, {{ $maxBytes }}, @js(__('ui.imageHint')), @js(__('ui.galleryHint', ['max' => $maxImages])))">
            <div x-show="items.length" class="grid grid-cols-3 gap-2">
                <template x-for="(item, i) in items" :key="item.url">
                    <div class="relative overflow-hidden rounded-xl border">
                        <img :src="item.url" alt="" class="aspect-square w-full object-cover">
                        <button type="button" x-on:click="remove(i)" class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full bg-black/60 text-white" aria-label="{{ __('ui.removeImage') }}"><x-icon name="close" :size="14" /></button>
                        <span class="absolute bottom-1 left-1 rounded bg-black/60 px-1.5 text-[10.5px] font-bold text-white" x-text="i + 1"></span>
                    </div>
                </template>
            </div>
            <label x-show="items.length < max" class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-dashed px-4 py-6 text-center transition hover:border-brand-400">
                <x-icon name="gallery" :size="26" class="muted" />
                <span class="text-[13.5px] font-bold" x-text="items.length ? @js(__('ui.addMoreImages')) : @js(__('ui.uploadImages'))">{{ __('ui.uploadImages') }}</span>
                <span class="muted text-[12px]">{{ __('ui.galleryHint', ['max' => $maxImages]) }}</span>
                <input type="file" accept="image/png,image/jpeg,image/webp" multiple class="sr-only" x-on:change="add($event)">
            </label>
            <input x-ref="files" type="file" name="images[]" multiple class="hidden" tabindex="-1" aria-hidden="true">
            <p x-show="error" x-text="error" class="text-[12.5px] font-semibold text-red-600" role="alert"></p>
            @error('images')<p class="text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
            @error('images.*')<p class="text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
        </div>

        @if ($videoEnabled)
            {{-- Video + details --}}
            <div x-show="kind === 'video'" x-cloak class="space-y-3"
                 x-data="videoPicker({{ $videoMaxBytes }}, {{ $videoMaxSeconds }}, @js(['size' => __('ui.videoTooBig', ['mb' => (int) round($videoMaxBytes / 1048576)]), 'long' => __('ui.videoTooLong', ['seconds' => $videoMaxSeconds]), 'bad' => __('ui.videoInvalid')]))">
                <template x-if="preview">
                    <div class="overflow-hidden rounded-xl border">
                        <video :src="preview" class="max-h-64 w-full bg-black" muted playsinline controls preload="metadata"></video>
                        <div class="flex items-center gap-2 border-t p-2">
                            <span class="muted flex-1 truncate px-1 text-[12px] font-semibold" x-text="info"></span>
                            <button type="button" x-on:click="clear()" class="rounded-lg border px-3 py-2 text-[12.5px] font-semibold text-red-600 transition hover:bg-red-500/10">{{ __('ui.removeVideo') }}</button>
                        </div>
                    </div>
                </template>
                <label x-show="!preview" class="flex cursor-pointer flex-col items-center gap-2 rounded-xl border border-dashed px-4 py-8 text-center transition hover:border-brand-400">
                    <x-icon name="video" :size="26" class="muted" />
                    <span class="text-[13.5px] font-bold">{{ __('ui.uploadVideo') }}</span>
                    <span class="muted text-[12px]">{{ __('ui.videoHint', ['mb' => (int) round($videoMaxBytes / 1048576), 'minutes' => intdiv($videoMaxSeconds, 60)]) }}</span>
                    <input x-ref="file" type="file" name="video" accept="video/mp4,video/quicktime,video/webm,video/3gpp,.mkv" class="sr-only" x-on:change="pick($event)">
                </label>
                <x-alert tone="brand" icon="info">{{ __('ui.videoWillCompress') }}</x-alert>
                <p x-show="error" x-text="error" class="text-[12.5px] font-semibold text-red-600" role="alert"></p>
                @error('video')<p class="text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
            </div>
        @endif

        <div x-show="kind !== 'text'">
            <x-field :label="__('ui.caption')" name="caption">
                <textarea id="caption" name="caption" rows="3" maxlength="2000" placeholder="{{ __('ui.captionPlaceholder') }}" class="input resize-y">{{ old('caption') }}</textarea>
            </x-field>
        </div>

        {{-- Text + details --}}
        <div x-show="kind === 'text'" x-cloak>
            <x-field :label="__('ui.postTypeText')" name="body_html">
                <div x-data="richText(@js(old('body_html', '')))" class="overflow-hidden rounded-xl border focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/15">
                    <div class="flex flex-wrap gap-1 border-b page-bg px-2 py-1.5" role="toolbar" aria-label="{{ __('ui.postTypeText') }}">
                        @foreach ([
                            ['bold', null, 'bold', '<span class="font-black">B</span>'],
                            ['italic', null, 'italic', '<span class="font-serif italic">I</span>'],
                            ['underline', null, 'underline', '<span class="underline">U</span>'],
                            ['formatBlock', '<h3>', 'heading', '<span class="text-[12px] font-black">H</span>'],
                            ['insertUnorderedList', null, 'bulletList', '<span class="text-[13px]">•—</span>'],
                            ['insertOrderedList', null, 'numberedList', '<span class="text-[12px] font-bold">1.</span>'],
                            ['removeFormat', null, 'clearFormat', '<span class="text-[12px] font-bold">✕</span>'],
                        ] as [$cmd, $arg, $label, $glyph])
                            <button type="button" title="{{ __('ui.'.$label) }}" aria-label="{{ __('ui.'.$label) }}"
                                    x-on:mousedown.prevent x-on:click="exec(@js($cmd), @js($arg))"
                                    class="grid h-7 w-8 place-items-center rounded-lg transition hover:bg-black/8 dark:hover:bg-white/12">{!! $glyph !!}</button>
                        @endforeach
                    </div>
                    <div x-ref="editor" contenteditable="true" role="textbox" aria-multiline="true" aria-label="{{ __('ui.bodyPlaceholder') }}"
                         data-placeholder="{{ __('ui.bodyPlaceholder') }}" x-on:input="sync()" x-on:paste="paste($event)"
                         class="rte-editor rte-content max-h-[280px] min-h-[140px] overflow-y-auto px-3.5 py-3 text-[14px] outline-none"></div>
                    <input type="hidden" name="body_html" x-bind:value="html">
                </div>
            </x-field>
        </div>

        <div>
            <p class="muted mb-2 text-[12px] font-bold uppercase tracking-wide">{{ __('ui.postDetailsHeading') }}</p>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-field :label="__('ui.role')" name="role"><input id="role" name="role" value="{{ old('role') }}" required maxlength="120" class="input"></x-field>
                <x-field :label="__('ui.location')" name="location"><input id="location" name="location" value="{{ old('location', $user->employerProfile?->city) }}" maxlength="120" class="input"></x-field>
                <x-field :label="__('ui.salary')" name="salary"><input id="salary" name="salary" value="{{ old('salary') }}" maxlength="120" class="input"></x-field>
                <x-field :label="__('ui.openings')" name="openings"><input id="openings" type="number" min="1" max="10000" name="openings" value="{{ old('openings', 1) }}" required class="input"></x-field>
                <x-field :label="__('ui.deadline')" name="deadline"><input id="deadline" type="date" name="deadline" value="{{ old('deadline') }}" min="{{ now(config('app.display_timezone'))->toDateString() }}" class="input"></x-field>
                <x-field :label="__('ui.contact')" name="contact"><input id="contact" name="contact" value="{{ old('contact', $user->employerProfile?->contact_phone) }}" maxlength="120" class="input"></x-field>
            </div>
        </div>

        @if ($jobs->isNotEmpty())
            <x-field :label="__('ui.linkJob')" name="job_listing_id">
                <select id="job_listing_id" name="job_listing_id" class="input">
                    <option value="">{{ __('ui.none') }}</option>
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}" @selected(old('job_listing_id') == $job->id)>{{ $job->title }} ({{ $job->reference }})</option>
                    @endforeach
                </select>
            </x-field>
        @endif

        <x-button type="submit" full x-bind:disabled="busy">
            <x-icon name="send" :size="16" />
            <span x-text="busy ? (kind === 'video' ? @js(__('ui.uploadingVideo')) : @js(__('ui.publishing'))) : @js(__('ui.publish'))">{{ __('ui.publish') }}</span>
        </x-button>
    </form>
</x-layouts.app>
