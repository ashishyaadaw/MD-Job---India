@props(['post', 'compact' => false])
{{-- Deliberately reaction-free: job seekers read, save, share and apply. No likes, comments or emoji. --}}
@php
    $viewer = app(\App\Services\ViewerState::class);
    $profile = $post->author?->employerProfile;
    $authorName = (string) ($profile?->organization_name ?? $post->author?->name);
    $verified = $profile?->verification_status === 'verified';
    $canSeeContact = auth()->user()?->can('viewContact', $post) ?? false;
    $body = $post->kind === 'text' ? app(\App\Services\RichText::class)->sanitize($post->body->get()) : null;
@endphp
<article class="border-y surface sm:rounded-2xl sm:border">
    <header class="flex items-start gap-3 px-4 pt-3.5">
        <x-avatar :name="$authorName" :tone="$profile?->avatar_tone ?? 'brand'" />
        <div class="min-w-0 flex-1">
            <div class="flex items-center gap-1.5">
                <span class="truncate text-[14.5px] font-bold">{{ $authorName }}</span>
                @if ($verified)
                    <span class="grid h-4 w-4 shrink-0 place-items-center rounded-full bg-brand-600 text-white" title="{{ __('ui.verifiedEmployer') }}">
                        <x-icon name="check" :size="11" :stroke="3" /><span class="sr-only">{{ __('ui.verifiedEmployer') }}</span>
                    </span>
                @endif
                <x-demo-badge :show="$post->is_demo" />
            </div>
            <p class="muted truncate text-[12px]">
                @if ($profile) {{ '@'.$profile->handle }} · @endif{{ time_ago($post->published_at ?? $post->created_at) }} · {{ __('ui.employerPost') }}
            </p>
        </div>
        @if ($post->status === 'published' && $post->media_status === 'ready')
            <livewire:save-button type="post" :target-id="$post->id" :saved="$viewer->savedPost($post->id)" :key="'save-post-'.$post->id" />
        @elseif ($post->status === 'published')
            <x-badge tone="saffron">{{ $post->media_status === 'failed' ? __('ui.videoFailedBadge') : __('ui.videoProcessingBadge') }}</x-badge>
        @else
            <x-badge tone="saffron">{{ __('ui.post_status_'.$post->status) }}</x-badge>
        @endif
    </header>

    @if ($profile?->verified_licence_number)
        <p class="muted px-4 pt-2 text-[11px] font-medium">{{ __('ui.licenceNo') }} {{ $profile->verified_licence_number }}</p>
    @endif

    @if ($post->kind === 'image')
        <figure class="mt-3">
            @if ($post->image_path)
                <img src="{{ route('posts.image', $post) }}" alt="{{ $post->image_caption->isEmpty() ? $post->role : $post->image_caption }}"
                     loading="lazy" @if ($post->image_width) width="{{ $post->image_width }}" height="{{ $post->image_height }}" @endif
                     class="max-h-[460px] w-full bg-black/5 object-cover dark:bg-white/5">
            @else
                <div class="flex aspect-[4/3] w-full items-end bg-gradient-to-br p-5 text-white {{ \App\Support\Tone::poster($post->image_tone) }}">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-white/80">{{ $post->image_caption->isEmpty() ? __('ui.employerPost') : $post->image_caption }}</p>
                        <p class="mt-1 text-[22px] font-black leading-tight drop-shadow">{{ $post->role }}</p>
                        <p class="mt-1 text-[13px] font-semibold text-white/85">{{ $post->openings }} {{ mb_strtolower(__('ui.openings')) }} · {{ $post->location }}</p>
                    </div>
                </div>
            @endif
        </figure>
    @endif

    @if ($post->kind === 'gallery' && ($images = $post->media->where('type', 'image')->values())->isNotEmpty())
        @php $first = $images->first(); $portrait = $first->height > $first->width; @endphp
        <figure class="relative mt-3" x-data="gallery({{ $images->count() }})" aria-roledescription="carousel"
                aria-label="{{ $post->image_caption->isEmpty() ? $post->role : $post->image_caption }}">
            <div x-ref="track" x-on:scroll.debounce.60ms="onScroll()" tabindex="0"
                 class="flex snap-x snap-mandatory overflow-x-auto bg-black/5 [scrollbar-width:none] dark:bg-white/5 {{ $portrait ? 'aspect-[4/5]' : 'aspect-[4/3]' }} max-h-[520px]">
                @foreach ($images as $i => $img)
                    <img src="{{ route('posts.gallery', [$post, $img]) }}" alt="{{ $post->role }} ({{ $i + 1 }}/{{ $images->count() }})"
                         width="{{ $img->width }}" height="{{ $img->height }}" loading="lazy" decoding="async"
                         class="h-full w-full shrink-0 snap-center object-contain">
                @endforeach
            </div>
            <span class="absolute right-3 top-3 rounded-full bg-black/60 px-2 py-0.5 text-[11px] font-bold text-white" x-text="(index + 1) + ' / ' + count">1 / {{ $images->count() }}</span>
            <button type="button" x-show="index > 0" x-cloak x-on:click="go(index - 1)" aria-label="{{ __('ui.previous') }}"
                    class="absolute left-2 top-1/2 hidden -translate-y-1/2 rounded-full bg-black/50 p-1.5 text-white sm:block"><x-icon name="chevron-left" :size="18" /></button>
            <button type="button" x-show="index < count - 1" x-on:click="go(index + 1)" aria-label="{{ __('ui.next') }}"
                    class="absolute right-2 top-1/2 hidden -translate-y-1/2 rounded-full bg-black/50 p-1.5 text-white sm:block"><x-icon name="chevron-right" :size="18" /></button>
            <div class="absolute inset-x-0 bottom-2 flex justify-center gap-1.5">
                @foreach ($images as $i => $img)
                    <button type="button" x-on:click="go({{ $i }})" aria-label="{{ $i + 1 }}"
                            class="h-1.5 rounded-full transition-all" x-bind:class="index === {{ $i }} ? 'w-4 bg-white' : 'w-1.5 bg-white/60'"></button>
                @endforeach
            </div>
        </figure>
    @endif

    @if ($post->kind === 'video')
        @php $video = $post->media->firstWhere('type', 'video'); @endphp
        @if ($video?->isReady())
            @php
                $w = $video->width ?: 16; $h = $video->height ?: 9;
                $ratio = max(9 / 16, min(16 / 9, $w / $h)); // clamp very tall/wide videos
                $dur = $video->duration_seconds ? sprintf('%d:%02d', intdiv($video->duration_seconds, 60), $video->duration_seconds % 60) : null;
            @endphp
            <figure class="relative mt-3 bg-black" style="aspect-ratio: {{ round($ratio, 4) }}"
                    x-data="videoPlayer(@js(['src' => route('posts.video', [$post, 'master.m3u8']), 'fallback' => route('posts.video', [$post, 'fallback.mp4'])]))">
                {{-- preload="none": nothing but the small poster loads until the viewer presses play. --}}
                <video x-ref="video" class="h-full max-h-[560px] w-full" preload="none" playsinline controls
                       poster="{{ route('posts.video', [$post, 'poster.jpg']) }}" aria-label="{{ $post->role }}"></video>
                <button type="button" x-show="!started" x-on:click="start()" class="absolute inset-0 grid place-items-center bg-black/25 text-white transition hover:bg-black/35">
                    <span class="grid h-16 w-16 place-items-center rounded-full bg-black/60 backdrop-blur"><x-icon name="play" :size="30" /></span>
                    <span class="sr-only">{{ __('ui.playVideo') }}</span>
                </button>
                @if ($dur)
                    <span x-show="!started" class="pointer-events-none absolute bottom-3 right-3 rounded-md bg-black/70 px-1.5 py-0.5 text-[11.5px] font-bold text-white">{{ $dur }}</span>
                @endif
                <span x-show="!started && saver" x-cloak class="pointer-events-none absolute bottom-3 left-3 rounded-md bg-black/70 px-1.5 py-0.5 text-[11px] font-semibold text-white">{{ __('ui.dataSaverOn') }}</span>
                <label x-show="started && levels.length > 1" x-cloak class="absolute right-2 top-2">
                    <span class="sr-only">{{ __('ui.videoQuality') }}</span>
                    <select x-on:change="setLevel(+$event.target.value)" class="rounded-md border-0 bg-black/70 py-1 pl-2 pr-6 text-[11.5px] font-bold text-white">
                        <option value="-1">{{ __('ui.qualityAuto') }}</option>
                        <template x-for="l in levels" :key="l.i"><option :value="l.i" x-text="l.h + 'p'" :selected="level === l.i"></option></template>
                    </select>
                </label>
            </figure>
        @else
            <div class="mx-4 mt-3 flex aspect-video flex-col items-center justify-center gap-2 rounded-2xl border border-dashed text-center">
                <x-icon name="video" :size="28" class="muted" />
                <p class="px-6 text-[13px] font-semibold">{{ $video?->status === 'failed' ? __('ui.videoFailed') : __('ui.videoProcessing') }}</p>
            </div>
        @endif
    @endif

    <div class="px-4 pb-1 pt-3">
        @if ($post->kind === 'text')
            <div class="rte-content text-[14px] {{ $compact ? 'line-clamp-6' : '' }}">{!! $body !!}</div>
        @else
            <p class="text-[14px] leading-relaxed {{ $compact ? 'line-clamp-4' : '' }}">{{ $post->body }}</p>
        @endif
        @if ($post->source_lang && ! $post->body->has(app()->getLocale()))
            <p class="muted mt-1.5 text-[11px] italic">{{ $post->source_lang === 'hi' ? __('ui.postedInHindi') : __('ui.postedInEnglish') }}</p>
        @endif
    </div>

    <dl class="mx-4 mt-2.5 grid grid-cols-2 gap-x-3 gap-y-2 rounded-2xl border page-bg px-3.5 py-3 text-[12.5px]">
        @foreach ([
            ['role', $post->role, null],
            ['salary', $post->salary->isEmpty() ? '—' : $post->salary, null],
            ['location', $post->location->isEmpty() ? '—' : $post->location, 'pin'],
            ['openings', $post->openings, null],
            ['deadline', fmt_date($post->deadline), 'clock'],
        ] as [$label, $value, $icon])
            <div class="min-w-0">
                <dt class="muted flex items-center gap-1 text-[10.5px] font-bold uppercase tracking-wide">@if ($icon)<x-icon :name="$icon" :size="12" />@endif{{ __('ui.'.$label) }}</dt>
                <dd class="truncate font-semibold">{{ $value }}</dd>
            </div>
        @endforeach
        <div class="min-w-0" id="contact-{{ $post->id }}">
            <dt class="muted text-[10.5px] font-bold uppercase tracking-wide">{{ __('ui.contact') }}</dt>
            <dd class="truncate font-semibold">
                @if ($canSeeContact) {{ $post->contact ?: '—' }} @else <a href="{{ route('login') }}" class="text-brand-600 dark:text-brand-300">{{ __('ui.signIn') }}</a> @endif
            </dd>
        </div>
    </dl>

    <footer class="mt-3 flex items-center gap-2 border-t px-3 py-2.5">
        @if ($post->jobListing && $post->jobListing->isLive())
            <a href="{{ route('jobs.show', $post->jobListing) }}"
               class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-[13.5px] font-bold text-white transition hover:bg-brand-700">
                <x-icon name="send" :size="16" /> {{ $viewer->applied($post->jobListing->id) ? __('ui.applied') : __('ui.viewLinkedJob') }}
            </a>
        @else
            <a href="{{ route('posts.show', $post) }}#contact-{{ $post->id }}"
               class="flex flex-1 items-center justify-center gap-2 rounded-xl bg-brand-600 px-4 py-2.5 text-[13.5px] font-bold text-white transition hover:bg-brand-700">
                <x-icon name="phone" :size="16" /> {{ __('ui.contactEmployer') }}
            </a>
        @endif
        <button type="button" x-data="share(@js($post->role->get()), @js(route('posts.show', $post)), @js(__('ui.copied')))" x-on:click="run()"
                class="rounded-xl border px-3.5 py-2.5 text-[13px] font-semibold muted transition hover:border-brand-400" aria-label="{{ __('ui.share') }}">
            <x-icon name="share" :size="16" />
        </button>
        @if ($compact)
            <a href="{{ route('posts.show', $post) }}" class="rounded-xl border px-3.5 py-2.5 text-[13px] font-semibold text-brand-600 transition hover:border-brand-400 dark:text-brand-300">{{ __('ui.details') }}</a>
        @endif
    </footer>
</article>
