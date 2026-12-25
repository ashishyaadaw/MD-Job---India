<?php

namespace App\Services;

use App\Exceptions\MediaRejected;
use App\Jobs\ProcessPostVideo;
use App\Models\ModerationDecision;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use App\Support\Tone;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class PostService
{
    public function __construct(
        private readonly Settings $settings,
        private readonly RichText $richText,
        private readonly ImageProcessor $images,
        private readonly VideoTranscoder $videos,
    ) {}

    /**
     * @param  array<string,mixed>  $data  validated input
     * @param  list<UploadedFile>  $gallery
     *
     * @throws MediaRejected when an upload cannot be used
     */
    public function create(User $employer, array $data, ?UploadedFile $image = null, array $gallery = [], ?UploadedFile $video = null): Post
    {
        $lang = $data['source_lang'];
        $kind = $data['kind'];
        $stored = null;
        $galleryStored = [];
        $videoSource = null;

        try {
            if ($kind === 'image' && $image) {
                $stored = $this->images->storePostImage($image);
            }
            if ($kind === 'gallery') {
                foreach ($gallery as $file) {
                    $galleryStored[] = $this->images->storePostImage($file);
                }
            }
            if ($kind === 'video' && $video) {
                $videoSource = $this->acceptVideo($video);
            }
        } catch (MediaRejected $e) {
            $this->discard($stored, $galleryStored, $videoSource);
            throw $e;
        } catch (RuntimeException $e) {
            $this->discard($stored, $galleryStored, $videoSource);
            throw new MediaRejected($kind === 'gallery' ? 'images' : 'image', __('ui.imageHint'));
        }
        $captioned = in_array($kind, ['image', 'gallery', 'video'], true);

        try {
            $post = DB::transaction(function () use ($employer, $data, $lang, $kind, $captioned, $stored, $galleryStored, $videoSource) {
                $post = new Post([
                    'kind' => $kind,
                    'source_lang' => $lang,
                    'body' => [$lang => $kind === 'text'
                        ? $this->richText->sanitize($data['body_html'] ?? '')
                        : trim((string) ($data['caption'] ?? ''))],
                    'image_caption' => $captioned ? [$lang => trim((string) ($data['caption'] ?? ''))] : null,
                    'role' => [$lang => $data['role']],
                    'location' => [$lang => $data['location'] ?? ''],
                    'salary' => [$lang => $data['salary'] ?? ''],
                    'openings' => $data['openings'],
                    'deadline' => $data['deadline'] ?? null,
                    'contact' => $data['contact'] ?? null,
                    'job_listing_id' => $data['job_listing_id'] ?? null,
                ]);
                $post->user_id = $employer->id;
                $post->image_tone = Tone::pick($employer->id);
                if ($stored) {
                    $post->forceFill([
                        'image_path' => $stored['path'],
                        'image_mime' => $stored['mime'],
                        'image_width' => $stored['width'],
                        'image_height' => $stored['height'],
                    ]);
                }

                $post->media_status = $videoSource ? 'processing' : 'ready';

                if ($this->requiresReview($employer)) {
                    $post->status = 'pending';
                } else {
                    $post->status = 'published';
                    $post->published_at = now();
                }
                $post->save();

                foreach ($galleryStored as $i => $img) {
                    $post->media()->create([
                        'type' => 'image', 'position' => $i, 'path' => $img['path'], 'mime' => $img['mime'],
                        'width' => $img['width'], 'height' => $img['height'], 'status' => 'ready',
                    ]);
                }
                if ($videoSource) {
                    $post->media()->create([
                        'type' => 'video', 'position' => 0, 'status' => 'processing',
                        'path' => $videoSource['dir'], 'source_path' => $videoSource['source'],
                        'width' => $videoSource['width'], 'height' => $videoSource['height'],
                        'duration_seconds' => $videoSource['duration'],
                    ]);
                }
                Audit::log('post.created', $post, ['status' => $post->status, 'kind' => $post->kind], $employer->id);

                return $post;
            });
        } catch (\Throwable $e) {
            $this->discard($stored, $galleryStored, $videoSource);
            throw $e;
        }

        if ($videoSource) {
            // Runs after the response on a queue worker; never in the request.
            ProcessPostVideo::dispatch($post->video()->firstOrFail())->afterCommit();
        }

        return $post;
    }

    /**
     * Keeps the upload privately until the queue transcodes it. ffprobe runs
     * now so the employer gets an immediate answer for unusable files.
     *
     * @return array{source:string, dir:string, width:int, height:int, duration:int}
     */
    private function acceptVideo(UploadedFile $video): array
    {
        if (! $this->videos->available()) {
            throw new MediaRejected('video', __('ui.videoUnavailable'));
        }
        try {
            $info = $this->videos->probe($video->getRealPath());
        } catch (RuntimeException) {
            throw new MediaRejected('video', __('ui.videoInvalid'));
        }
        $max = (int) config('mdjob.video.max_duration_seconds');
        if ($info['duration'] < 1 || $info['duration'] > $max + 0.5) {
            throw new MediaRejected('video', __('ui.videoTooLong', ['seconds' => $max]));
        }
        if ($info['width'] < 144 || $info['height'] < 144 || $info['width'] > 7680 || $info['height'] > 7680) {
            throw new MediaRejected('video', __('ui.videoInvalid'));
        }

        $key = now()->format('Y/m').'/'.Str::random(40);
        $source = Storage::disk('local')->putFileAs('video-uploads', $video, Str::random(40).'.upload');

        return [
            'source' => $source,
            'dir' => 'post-videos/'.$key,
            'width' => $info['width'],
            'height' => $info['height'],
            'duration' => (int) round($info['duration']),
        ];
    }

    /** Removes files stored for a post that was never created. */
    private function discard(?array $stored, array $gallery, ?array $video): void
    {
        $disk = Storage::disk('local');
        foreach (array_filter([$stored, ...$gallery]) as $img) {
            $disk->delete($img['path']);
        }
        if ($video) {
            $disk->delete($video['source']);
        }
    }

    public function delete(Post $post, User $actor): void
    {
        DB::transaction(function () use ($post, $actor) {
            $disk = Storage::disk('local');
            if ($post->image_path) {
                $disk->delete($post->image_path);
            }
            foreach ($post->media as $media) {
                $this->deleteMediaFiles($media);
            }
            $post->media()->delete();
            $post->forceFill(['status' => 'removed', 'image_path' => null])->save();
            $post->delete();
            Audit::log('post.deleted', $post, [], $actor->id);
        });
    }

    public function deleteMediaFiles(PostMedia $media): void
    {
        $disk = Storage::disk('local');
        if ($media->type === 'video') {
            $disk->deleteDirectory($media->path);
            if ($media->source_path) {
                $disk->delete($media->source_path);
            }
        } else {
            $disk->delete($media->path);
        }
    }

    public function requiresReview(User $employer): bool
    {
        if (! $this->settings->get('posts_require_review')) {
            return false;
        }

        return ! ($this->settings->get('verified_employers_bypass_review') && $employer->isVerifiedEmployer());
    }

    public function moderate(Post $post, User $moderator, string $decision, ?string $reason): void
    {
        DB::transaction(function () use ($post, $moderator, $decision, $reason) {
            $from = $post->status;
            $to = match ($decision) {
                'approved', 'restored' => 'published',
                'rejected' => 'rejected',
                'removed' => 'removed',
            };
            $post->status = $to;
            if ($to === 'published') {
                $post->published_at ??= now();
                $post->rejection_reason = null;
            } else {
                $post->rejection_reason = $reason;
            }
            $post->forceFill(['reviewed_at' => now(), 'reviewed_by' => $moderator->id])->save();

            ModerationDecision::create([
                'moderator_id' => $moderator->id,
                'subject_type' => $post->getMorphClass(),
                'subject_id' => $post->id,
                'decision' => $decision,
                'reason' => $reason,
                'created_at' => now(),
            ]);
            Audit::log('post.'.$decision, $post, ['status' => ['from' => $from, 'to' => $to], 'reason' => $reason], $moderator->id);
        });
    }
}
