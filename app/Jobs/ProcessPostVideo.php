<?php

namespace App\Jobs;

use App\Models\PostMedia;
use App\Services\Audit;
use App\Services\VideoTranscoder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

/**
 * Transcodes an uploaded post video in the background. The post stays hidden
 * from the feed (media_status = processing) until this finishes; the original
 * upload is deleted either way.
 */
class ProcessPostVideo implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public function __construct(public PostMedia $media)
    {
        $this->timeout = (int) config('mdjob.video.timeout_seconds', 900) + 600;
    }

    public function handle(VideoTranscoder $transcoder): void
    {
        $media = $this->media->fresh(['post']);
        if (! $media || ! $media->source_path || ! $media->post) {
            return;
        }

        $disk = Storage::disk('local');
        try {
            $result = $transcoder->transcode($disk->path($media->source_path), $disk->path($media->path));
        } catch (\Throwable $e) {
            $this->markFailed($media, $e->getMessage());

            return;
        }

        $disk->delete($media->source_path);
        $media->forceFill([
            'status' => 'ready',
            'source_path' => null,
            'error' => null,
            'mime' => 'application/vnd.apple.mpegurl',
            'width' => $result['width'],
            'height' => $result['height'],
            'duration_seconds' => $result['duration'],
            'size_bytes' => $result['size_bytes'],
            'renditions' => $result['renditions'],
            'has_poster' => true,
        ])->save();
        $media->post->forceFill(['media_status' => 'ready'])->save();
        Audit::log('post.media_ready', $media->post, ['size_bytes' => $result['size_bytes']]);
    }

    public function failed(?\Throwable $e): void
    {
        if ($media = $this->media->fresh(['post'])) {
            $this->markFailed($media, $e?->getMessage() ?? 'failed');
        }
    }

    private function markFailed(PostMedia $media, string $reason): void
    {
        $disk = Storage::disk('local');
        if ($media->source_path) {
            $disk->delete($media->source_path);
        }
        $disk->deleteDirectory($media->path);
        $media->forceFill(['status' => 'failed', 'source_path' => null, 'error' => mb_substr($reason, 0, 250)])->save();
        $media->post?->forceFill(['media_status' => 'failed'])->save();
        if ($media->post) {
            Audit::log('post.media_failed', $media->post, []);
        }
    }
}
