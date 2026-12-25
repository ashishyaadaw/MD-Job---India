<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;
use RuntimeException;

/**
 * Wraps ffmpeg/ffprobe. Uploaded videos are decoded once and encoded into an
 * adaptive HLS ladder (H.264 + AAC, 4-second segments, aligned keyframes) so a
 * player can start on the smallest rendition and switch up or down as the
 * connection allows. Capped CRF keeps files small for simple scenes while
 * maxrate/bufsize stop bitrate spikes that would stall slow connections.
 *
 * Output folder layout: master.m3u8, {N}p.m3u8, {N}p_000.ts…, poster.jpg and
 * fallback.mp4 (the lowest rendition remuxed — no extra encode).
 */
class VideoTranscoder
{
    /** Containers we accept from ffprobe's format_name. */
    private const FORMATS = ['mov', 'mp4', 'm4a', '3gp', '3g2', 'mj2', 'matroska', 'webm'];

    /** Files a client may request from a video folder. */
    public const SERVABLE = '/^(master\.m3u8|\d{3,4}p\.m3u8|\d{3,4}p_\d{3,5}\.ts|poster\.jpg|fallback\.mp4)$/';

    public function available(): bool
    {
        return Cache::remember('mdjob.ffmpeg_available', now()->addMinutes(10), function () {
            try {
                return Process::timeout(15)->run([config('mdjob.video.ffmpeg'), '-hide_banner', '-version'])->successful()
                    && Process::timeout(15)->run([config('mdjob.video.ffprobe'), '-hide_banner', '-version'])->successful();
            } catch (\Throwable) {
                return false;
            }
        });
    }

    /**
     * @return array{duration: float, width: int, height: int, fps: float, audio: bool}
     *
     * @throws RuntimeException when the file is not a usable video
     */
    public function probe(string $path): array
    {
        $result = Process::timeout(60)->run([
            config('mdjob.video.ffprobe'), '-v', 'error', '-protocol_whitelist', 'file',
            '-print_format', 'json', '-show_format', '-show_streams', $path,
        ]);
        $data = json_decode($result->output(), true);
        if (! $result->successful() || ! is_array($data)) {
            throw new RuntimeException('Video could not be read.');
        }

        $formats = explode(',', (string) ($data['format']['format_name'] ?? ''));
        if (array_intersect($formats, self::FORMATS) === []) {
            throw new RuntimeException('Unsupported container.');
        }

        $video = collect($data['streams'] ?? [])->firstWhere('codec_type', 'video');
        if (! $video || empty($video['width']) || empty($video['height'])) {
            throw new RuntimeException('No video stream.');
        }

        $width = (int) $video['width'];
        $height = (int) $video['height'];
        $rotation = (int) ($video['tags']['rotate'] ?? collect($video['side_data_list'] ?? [])->firstWhere('rotation')['rotation'] ?? 0);
        if (abs($rotation) % 180 === 90) {
            [$width, $height] = [$height, $width];
        }

        [$num, $den] = array_map('floatval', explode('/', (string) ($video['avg_frame_rate'] ?? '0/1')) + [1 => 1]);
        $fps = $den > 0 ? $num / $den : 0.0;

        return [
            'duration' => (float) ($data['format']['duration'] ?? $video['duration'] ?? 0),
            'width' => $width,
            'height' => $height,
            'fps' => $fps,
            'audio' => collect($data['streams'] ?? [])->contains('codec_type', 'audio'),
        ];
    }

    /**
     * Transcodes $source into $outDir (created if missing).
     *
     * @return array{width: int, height: int, duration: int, size_bytes: int, renditions: list<array{height:int, bandwidth:int}>}
     */
    public function transcode(string $source, string $outDir): array
    {
        $info = $this->probe($source);
        File::ensureDirectoryExists($outDir);

        $ladder = $this->ladder($info['width'], $info['height']);
        $portrait = $info['height'] > $info['width'];
        $fps = $info['fps'] > 0 ? min(30, (int) round($info['fps'])) : 30;
        $seg = (int) config('mdjob.video.segment_seconds', 4);

        // Decode once, split into one scaled branch per rendition.
        $n = count($ladder);
        $filter = "[0:v]fps={$fps},split={$n}".implode('', array_map(fn ($i) => "[s{$i}]", array_keys($ladder))).';';
        foreach ($ladder as $i => $r) {
            $scale = $portrait ? "{$r['height']}:-2" : "-2:{$r['height']}";
            $filter .= "[s{$i}]scale={$scale}:flags=lanczos,format=yuv420p[v{$i}];";
        }

        $args = [
            config('mdjob.video.ffmpeg'), '-hide_banner', '-nostdin', '-y', '-loglevel', 'error',
            '-protocol_whitelist', 'file', '-i', $source,
            '-filter_complex', rtrim($filter, ';'),
            '-threads', (string) config('mdjob.video.threads', 2),
        ];
        $streamMap = [];
        foreach ($ladder as $i => $r) {
            $args = [...$args, '-map', "[v{$i}]"];
            if ($info['audio']) {
                $args = [...$args, '-map', '0:a:0'];
            }
            $streamMap[] = "v:{$i}".($info['audio'] ? ",a:{$i}" : '').",name:{$r['height']}p";
        }
        $args = [...$args, '-c:v', 'libx264', '-preset', (string) config('mdjob.video.preset', 'slow'),
            '-profile:v', 'main', '-sc_threshold', '0', '-g', (string) ($fps * $seg), '-keyint_min', (string) ($fps * $seg),
            '-force_key_frames', "expr:gte(t,n_forced*{$seg})"];
        foreach ($ladder as $i => $r) {
            $args = [...$args,
                "-crf:v:{$i}", (string) $r['crf'],
                "-maxrate:v:{$i}", $r['maxrate'].'k',
                "-bufsize:v:{$i}", ($r['maxrate'] * 2).'k',
            ];
            if ($info['audio']) {
                $args = [...$args, "-b:a:{$i}", $r['audio'].'k', "-ac:a:{$i}", (string) $r['channels']];
            }
        }
        if ($info['audio']) {
            $args = [...$args, '-c:a', 'aac', '-ar', '44100'];
        }
        $args = [...$args,
            '-f', 'hls', '-hls_time', (string) $seg, '-hls_playlist_type', 'vod',
            '-hls_flags', 'independent_segments', '-hls_segment_type', 'mpegts',
            '-master_pl_name', 'master.m3u8',
            '-hls_segment_filename', '%v_%03d.ts',
            '-var_stream_map', implode(' ', $streamMap),
            '%v.m3u8',
        ];

        $this->run($args, $outDir, (int) config('mdjob.video.timeout_seconds', 900));

        // Progressive fallback for players without HLS: remux the smallest rendition.
        $lowest = $ladder[0]['height'].'p.m3u8';
        $this->run([config('mdjob.video.ffmpeg'), '-hide_banner', '-nostdin', '-y', '-loglevel', 'error',
            '-protocol_whitelist', 'file', '-i', $lowest, '-c', 'copy', '-bsf:a', 'aac_adtstoasc',
            '-movflags', '+faststart', 'fallback.mp4'], $outDir, 300);

        // Poster frame from the source, sized for feed cards.
        $at = $info['duration'] > 2 ? 1.0 : 0.0;
        $this->run([config('mdjob.video.ffmpeg'), '-hide_banner', '-nostdin', '-y', '-loglevel', 'error',
            '-protocol_whitelist', 'file', '-ss', (string) $at, '-i', $source, '-frames:v', '1',
            '-vf', $portrait ? 'scale=480:-2' : 'scale=-2:480', '-q:v', '5', 'poster.jpg'], $outDir, 120);

        if (! is_file($outDir.'/master.m3u8') || ! is_file($outDir.'/poster.jpg')) {
            throw new RuntimeException('Transcode produced no output.');
        }

        $size = 0;
        foreach (File::files($outDir) as $file) {
            $size += $file->getSize();
        }

        return [
            'width' => $info['width'],
            'height' => $info['height'],
            'duration' => (int) round($info['duration']),
            'size_bytes' => $size,
            'renditions' => array_map(fn ($r) => [
                'height' => $r['height'],
                'bandwidth' => ($r['maxrate'] + ($info['audio'] ? $r['audio'] : 0)) * 1000,
            ], $ladder),
        ];
    }

    /**
     * Renditions whose short edge does not exceed the source's: no upscaling.
     * A source smaller than the lowest rung still gets one rendition.
     *
     * @return list<array{height:int, crf:int, maxrate:int, audio:int, channels:int}>
     */
    public function ladder(int $width, int $height): array
    {
        $short = min($width, $height);
        $all = config('mdjob.video.renditions');
        $ladder = array_values(array_filter($all, fn ($r) => $r['height'] <= $short));
        if ($ladder === []) {
            $ladder = [['height' => max(2, $short - ($short % 2))] + $all[0]];
        }

        return $ladder;
    }

    /** @param list<string> $args */
    private function run(array $args, string $cwd, int $timeout): void
    {
        $result = Process::path($cwd)->timeout($timeout)->run($args);
        if (! $result->successful()) {
            // ffmpeg errors describe the media, not the user; keep them short.
            Log::warning('video.transcode_failed', ['exit' => $result->exitCode(), 'error' => mb_substr($result->errorOutput(), 0, 500)]);
            throw new RuntimeException('ffmpeg exited with code '.$result->exitCode());
        }
    }
}
