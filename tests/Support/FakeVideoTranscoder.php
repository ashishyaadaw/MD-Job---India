<?php

namespace Tests\Support;

use App\Services\VideoTranscoder;
use Illuminate\Support\Facades\File;
use RuntimeException;

/** Stands in for ffmpeg in tests: writes a minimal HLS folder instantly. */
class FakeVideoTranscoder extends VideoTranscoder
{
    public bool $isAvailable = true;

    public float $duration = 20.0;

    public bool $fail = false;

    public int $transcodes = 0;

    public function available(): bool
    {
        return $this->isAvailable;
    }

    public function probe(string $path): array
    {
        return ['duration' => $this->duration, 'width' => 1280, 'height' => 720, 'fps' => 30.0, 'audio' => true];
    }

    public function transcode(string $source, string $outDir): array
    {
        $this->transcodes++;
        if ($this->fail) {
            throw new RuntimeException('ffmpeg exited with code 1');
        }
        File::ensureDirectoryExists($outDir);
        File::put($outDir.'/master.m3u8', "#EXTM3U\n#EXT-X-STREAM-INF:BANDWIDTH=348000,RESOLUTION=426x240\n240p.m3u8\n");
        File::put($outDir.'/240p.m3u8', "#EXTM3U\n#EXTINF:4.0,\n240p_000.ts\n#EXT-X-ENDLIST\n");
        File::put($outDir.'/240p_000.ts', str_repeat("\x47", 188));
        File::put($outDir.'/fallback.mp4', 'mp4');
        File::put($outDir.'/poster.jpg', 'jpg');

        return ['width' => 1280, 'height' => 720, 'duration' => (int) $this->duration, 'size_bytes' => 1000,
            'renditions' => [['height' => 240, 'bandwidth' => 348000]]];
    }
}
