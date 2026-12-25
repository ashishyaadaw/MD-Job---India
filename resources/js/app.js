import { Livewire, Alpine } from '../../vendor/livewire/livewire/dist/livewire.esm';

/*
 * Browser storage holds only harmless preferences (theme). Everything that
 * matters — accounts, saves, applications, posts — lives on the server.
 */
const THEME_KEY = 'mdjob-theme';

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);
        try {
            localStorage.setItem(THEME_KEY, this.dark ? 'dark' : 'light');
        } catch (e) {
            /* private mode — preference just isn't remembered */
        }
    },
});

Alpine.store('toast', {
    text: '',
    visible: false,
    timer: null,
    show(text) {
        if (!text) return;
        this.text = text;
        this.visible = true;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.visible = false), 2600);
    },
});

// Livewire components call $this->dispatch('toast', text: '...').
window.addEventListener('toast', (e) => Alpine.store('toast').show(e.detail?.text));

/* Auto-advancing, swipeable carousel (pauses on hover/focus, respects reduced motion). */
Alpine.data('carousel', (count, interval = 5200) => ({
    index: 0,
    paused: false,
    timer: null,
    touchX: null,
    init() {
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        this.timer = setInterval(() => {
            if (!this.paused && !document.hidden) this.go(this.index + 1);
        }, interval);
    },
    destroy() {
        clearInterval(this.timer);
    },
    go(i) {
        this.index = (i + count) % count;
    },
    touchStart(e) {
        this.touchX = e.touches[0].clientX;
        this.paused = true;
    },
    touchEnd(e) {
        if (this.touchX === null) return;
        const delta = e.changedTouches[0].clientX - this.touchX;
        if (Math.abs(delta) > 45) this.go(this.index + (delta < 0 ? 1 : -1));
        this.touchX = null;
        this.paused = false;
    },
}));

/*
 * Minimal contentEditable editor. The HTML it produces is re-sanitised on the
 * server against an allow-list; nothing here is trusted.
 */
Alpine.data('richText', (initial = '') => ({
    html: initial,
    init() {
        this.$refs.editor.innerHTML = initial;
    },
    exec(cmd, arg = null) {
        this.$refs.editor.focus();
        document.execCommand(cmd, false, arg);
        this.sync();
    },
    sync() {
        this.html = this.$refs.editor.innerHTML;
    },
    paste(e) {
        e.preventDefault();
        const text = e.clipboardData.getData('text/plain');
        document.execCommand('insertText', false, text);
        this.sync();
    },
}));

/* Native share sheet with clipboard fallback. */
Alpine.data('share', (title, url, copiedText) => ({
    async run() {
        try {
            if (navigator.share) {
                await navigator.share({ title, url });
                return;
            }
            await navigator.clipboard.writeText(url);
            Alpine.store('toast').show(copiedText);
        } catch (e) {
            /* user dismissed the share sheet */
        }
    },
}));

/* Chip input used for skills on the job form. */
Alpine.data('tagInput', (initial = [], max = 15) => ({
    tags: initial,
    draft: '',
    add() {
        const value = this.draft.trim().replace(/,$/, '');
        if (value && this.tags.length < max && !this.tags.some((t) => t.toLowerCase() === value.toLowerCase())) {
            this.tags.push(value);
        }
        this.draft = '';
    },
    remove(i) {
        this.tags.splice(i, 1);
    },
}));

/* Resend countdown for OTP. */
Alpine.data('countdown', (seconds) => ({
    left: seconds,
    init() {
        const t = setInterval(() => {
            this.left = Math.max(0, this.left - 1);
            if (this.left === 0) clearInterval(t);
        }, 1000);
    },
}));

/* Image picker preview for the composer (preview only; the server validates and re-encodes). */
Alpine.data('imagePicker', (maxBytes, tooBigText) => ({
    preview: null,
    error: null,
    pick(e) {
        const file = e.target.files?.[0];
        this.error = null;
        if (!file) {
            this.preview = null;
            return;
        }
        if (file.size > maxBytes) {
            this.error = tooBigText;
            e.target.value = '';
            this.preview = null;
            return;
        }
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = URL.createObjectURL(file);
    },
    clear() {
        this.$refs.file.value = '';
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = null;
    },
}));

// Multiple images. The visible input only collects picks; the hidden named
// input is rebuilt with DataTransfer so images can be added in batches and removed.
Alpine.data('galleryPicker', (max, maxBytes, tooBigText, tooManyText) => ({
    max,
    items: [],
    error: null,
    add(e) {
        this.error = null;
        for (const file of Array.from(e.target.files || [])) {
            if (this.items.length >= max) {
                this.error = tooManyText;
                break;
            }
            if (file.size > maxBytes || !/^image\/(jpeg|png|webp)$/.test(file.type)) {
                this.error = tooBigText;
                continue;
            }
            this.items.push({ file, url: URL.createObjectURL(file) });
        }
        e.target.value = '';
        this.sync();
    },
    remove(i) {
        URL.revokeObjectURL(this.items[i].url);
        this.items.splice(i, 1);
        this.sync();
    },
    sync() {
        const dt = new DataTransfer();
        this.items.forEach((item) => dt.items.add(item.file));
        this.$refs.files.files = dt.files;
    },
}));

// Checks size and length in the browser before a large upload starts.
Alpine.data('videoPicker', (maxBytes, maxSeconds, text) => ({
    preview: null,
    info: '',
    error: null,
    pick(e) {
        const file = e.target.files?.[0];
        this.error = null;
        this.reset();
        if (!file) return;
        if (file.size > maxBytes) {
            this.error = text.size;
            e.target.value = '';
            return;
        }
        const url = URL.createObjectURL(file);
        const probe = document.createElement('video');
        probe.preload = 'metadata';
        probe.onloadedmetadata = () => {
            const d = probe.duration;
            if (!Number.isFinite(d) || d > maxSeconds + 0.5) {
                this.error = Number.isFinite(d) ? text.long : text.bad;
                e.target.value = '';
                URL.revokeObjectURL(url);
                return;
            }
            const mb = (file.size / 1048576).toFixed(1);
            this.info = `${mb} MB · ${Math.floor(d / 60)}:${String(Math.round(d % 60)).padStart(2, '0')}`;
            this.preview = url;
        };
        // Some containers (e.g. HEVC .mov) do not preview in every browser; the server still checks them.
        probe.onerror = () => {
            this.info = `${(file.size / 1048576).toFixed(1)} MB`;
            this.preview = url;
        };
        probe.src = url;
    },
    reset() {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = null;
        this.info = '';
    },
    clear() {
        this.$refs.file.value = '';
        this.reset();
    },
}));

// Swipeable image carousel (native scroll-snap; JS only tracks the index).
Alpine.data('gallery', (count) => ({
    count,
    index: 0,
    onScroll() {
        const el = this.$refs.track;
        this.index = Math.min(count - 1, Math.round(el.scrollLeft / el.clientWidth));
    },
    go(i) {
        const el = this.$refs.track;
        el.scrollTo({ left: i * el.clientWidth, behavior: 'smooth' });
    },
}));

/**
 * Low-bandwidth video player. Nothing but the poster loads until play; hls.js
 * (light build) is fetched only then. Playback starts on the smallest
 * rendition and adapts upward as bandwidth allows. With Data Saver on or a
 * 2G connection, quality is capped at the lowest rung (the viewer can still
 * pick another) and buffers are kept short.
 */
const connection = () => navigator.connection || {};
const isSlowNetwork = () => {
    const c = connection();
    return Boolean(c.saveData) || /(^|-)2g$/.test(c.effectiveType || '');
};
let playing = null;

Alpine.data('videoPlayer', (cfg) => ({
    started: false,
    saver: isSlowNetwork(),
    levels: [],
    level: -1,
    hls: null,
    init() {
        const v = this.$refs.video;
        v.controls = false;
        // One video at a time; pause when scrolled away so it stops downloading.
        v.addEventListener('play', () => {
            if (playing && playing !== v) playing.pause();
            playing = v;
        });
        if ('IntersectionObserver' in window) {
            this.io = new IntersectionObserver(([entry]) => {
                if (!entry.isIntersecting && !v.paused) v.pause();
            }, { threshold: 0.25 });
            this.io.observe(v);
        }
    },
    async start() {
        this.started = true;
        const v = this.$refs.video;
        v.controls = true;
        const slow = isSlowNetwork();

        if (window.MediaSource || window.ManagedMediaSource) {
            try {
                const { default: Hls } = await import('hls.js/light');
                if (Hls.isSupported()) {
                    const hls = new Hls({
                        startLevel: 0,
                        capLevelToPlayerSize: true,
                        capLevelOnFPSDrop: true,
                        maxBufferLength: slow ? 12 : 30,
                        maxMaxBufferLength: slow ? 24 : 60,
                        backBufferLength: 30,
                        abrEwmaDefaultEstimate: slow ? 150_000 : 500_000,
                        abrBandWidthUpFactor: 0.6,
                        fragLoadPolicy: {
                            default: {
                                maxTimeToFirstByteMs: 15_000,
                                maxLoadTimeMs: 60_000,
                                timeoutRetry: { maxNumRetry: 4, retryDelayMs: 1000, maxRetryDelayMs: 8000 },
                                errorRetry: { maxNumRetry: 6, retryDelayMs: 1000, maxRetryDelayMs: 8000 },
                            },
                        },
                    });
                    hls.on(Hls.Events.MANIFEST_PARSED, (_, data) => {
                        this.levels = data.levels.map((l, i) => ({ i, h: l.height })).reverse();
                        if (slow) hls.autoLevelCapping = 0;
                        v.play().catch(() => {});
                    });
                    hls.on(Hls.Events.ERROR, (_, data) => {
                        if (!data.fatal) return;
                        if (data.type === Hls.ErrorTypes.NETWORK_ERROR) hls.startLoad();
                        else if (data.type === Hls.ErrorTypes.MEDIA_ERROR) hls.recoverMediaError();
                        else this.useFallback();
                    });
                    hls.loadSource(cfg.src);
                    hls.attachMedia(v);
                    this.hls = hls;
                    return;
                }
            } catch {
                // Script failed to load (offline?) — fall through to native playback.
            }
        }
        if (v.canPlayType('application/vnd.apple.mpegurl')) {
            v.src = cfg.src; // Safari / iOS: native adaptive HLS
        } else {
            v.src = cfg.fallback; // progressive 240p–360p MP4, range-requested
        }
        v.play().catch(() => {});
    },
    useFallback() {
        this.hls?.destroy();
        this.hls = null;
        this.levels = [];
        const v = this.$refs.video;
        v.src = cfg.fallback;
        v.play().catch(() => {});
    },
    setLevel(i) {
        this.level = i;
        if (!this.hls) return;
        this.hls.autoLevelCapping = -1;
        this.hls.currentLevel = i; // -1 = automatic
    },
    destroy() {
        this.io?.disconnect();
        this.hls?.destroy();
    },
}));

Livewire.start();
