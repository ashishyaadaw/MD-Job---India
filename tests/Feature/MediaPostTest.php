<?php

namespace Tests\Feature;

use App\Jobs\ProcessPostVideo;
use App\Models\Post;
use App\Models\PostMedia;
use App\Services\VideoTranscoder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeVideoTranscoder;
use Tests\TestCase;

class MediaPostTest extends TestCase
{
    use RefreshDatabase;

    private FakeVideoTranscoder $transcoder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedReference();
        Storage::fake('local');
        $this->transcoder = new FakeVideoTranscoder;
        $this->app->instance(VideoTranscoder::class, $this->transcoder);
    }

    private function details(array $overrides = []): array
    {
        return array_merge(['source_lang' => 'en', 'role' => 'Electrician', 'openings' => 3, 'caption' => 'Join our site team'], $overrides);
    }

    /** A real file whose bytes sniff as MP4 (the validator checks content, not the name). */
    private function mp4Upload(): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'vid');
        file_put_contents($path, "\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00mp42isom".str_repeat("\x00", 2048));

        return new UploadedFile($path, 'clip.mp4', 'video/mp4', null, true);
    }

    public function test_gallery_posts_store_each_image_privately_in_order(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details([
            'kind' => 'gallery',
            'images' => [
                UploadedFile::fake()->image('a.png', 800, 600),
                UploadedFile::fake()->image('b.jpg', 600, 900),
                UploadedFile::fake()->image('c.webp', 400, 400),
            ],
        ]))->assertRedirect(route('post.index'));

        $post = Post::firstOrFail();
        $this->assertSame('gallery', $post->kind);
        $this->assertSame('ready', $post->media_status);
        $media = $post->media;
        $this->assertSame([0, 1, 2], $media->pluck('position')->all());
        foreach ($media as $m) {
            $this->assertSame('image/jpeg', $m->mime);
            Storage::disk('local')->assertExists($m->path);
        }
        $this->assertArrayNotHasKey('path', $media->first()->toArray());

        // Pending: the owner can preview, a seeker cannot.
        $this->get(route('posts.gallery', [$post, $media[1]]))->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs($this->seeker())->get(route('posts.gallery', [$post, $media[1]]))->assertForbidden();

        // Published: public, and the card renders every image.
        $post->forceFill(['status' => 'published', 'published_at' => now()])->save();
        auth()->logout();
        $this->get(route('posts.gallery', [$post, $media[0]]))->assertOk()->assertHeader('Cache-Control', 'max-age=86400, public');
        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee(route('posts.gallery', [$post, $media[2]]), false);
    }

    public function test_gallery_media_ids_cannot_be_borrowed_from_another_post(): void
    {
        $employer = $this->employer();
        foreach (['First', 'Second'] as $role) {
            $this->actingAs($employer)->post(route('employer.posts.store'), $this->details([
                'kind' => 'gallery', 'role' => $role,
                'images' => [UploadedFile::fake()->image('a.png', 400, 400), UploadedFile::fake()->image('b.png', 400, 400)],
            ]));
        }
        [$first, $second] = Post::orderBy('id')->get();
        $first->forceFill(['status' => 'published', 'published_at' => now()])->save();
        auth()->logout();

        // The second post is still pending; its image is not reachable through the first post's URL.
        $this->get(route('posts.gallery', [$first, $second->media->first()]))->assertNotFound();
    }

    public function test_gallery_needs_at_least_two_and_at_most_the_limit(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details([
            'kind' => 'gallery', 'images' => [UploadedFile::fake()->image('a.png', 400, 400)],
        ]))->assertSessionHasErrors('images');

        $max = config('mdjob.uploads.gallery_max_images');
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details([
            'kind' => 'gallery', 'images' => array_map(fn ($i) => UploadedFile::fake()->image("{$i}.png", 300, 300), range(0, $max)),
        ]))->assertSessionHasErrors('images');

        $this->assertSame(0, Post::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_video_posts_are_queued_and_hidden_until_transcoded(): void
    {
        Queue::fake();
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details(['kind' => 'video', 'video' => $this->mp4Upload()]))
            ->assertRedirect(route('post.index'))
            ->assertSessionHas('status', __('ui.videoProcessing'));

        $post = Post::firstOrFail();
        $media = $post->video;
        $this->assertSame('processing', $post->media_status);
        $this->assertSame('processing', $media->status);
        Storage::disk('local')->assertExists($media->source_path);
        Queue::assertPushed(ProcessPostVideo::class, fn ($job) => $job->media->is($media));
        $this->assertSame(0, $this->transcoder->transcodes, 'Transcoding must not happen in the request.');

        // Even once approved, the post stays out of public view until the media is ready.
        $post->forceFill(['status' => 'published', 'published_at' => now()])->save();
        auth()->logout();
        $this->get(route('posts.show', $post))->assertForbidden();
        $this->assertSame(0, Post::query()->published()->count());

        // The worker runs the job.
        (new ProcessPostVideo($media))->handle($this->transcoder);

        $post->refresh();
        $media->refresh();
        $this->assertSame('ready', $post->media_status);
        $this->assertSame('ready', $media->status);
        $this->assertNull($media->source_path);
        $this->assertSame([], Storage::disk('local')->files('video-uploads'), 'The original upload is deleted.');
        $this->assertSame(1, Post::query()->published()->count());

        $this->get(route('posts.show', $post))->assertOk()
            ->assertSee('master.m3u8', false)
            ->assertSee('preload="none"', false);
        $this->get(route('posts.video', [$post, 'master.m3u8']))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.apple.mpegurl');
        $this->get(route('posts.video', [$post, '240p_000.ts']))->assertOk()->assertHeader('Content-Type', 'video/mp2t');
        $this->get(route('posts.video', [$post, 'poster.jpg']))->assertOk();
        $this->get(route('posts.video', [$post, 'fallback.mp4']))->assertOk()->assertHeader('Accept-Ranges', 'bytes');
    }

    public function test_only_transcoder_output_names_are_served(): void
    {
        $employer = $this->employer();
        // The sync queue in tests runs the (fake) transcode straight away.
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details(['kind' => 'video', 'video' => $this->mp4Upload()]));
        $post = Post::firstOrFail();
        $this->assertSame('ready', $post->media_status);
        $post->forceFill(['status' => 'published', 'published_at' => now()])->save();
        Storage::disk('local')->put($post->video->path.'/notes.txt', 'secret');

        foreach (['notes.txt', 'master.m3u8.bak', '..%2F..%2F.env', 'x.php', '240p.ts'] as $name) {
            $this->get('/media/posts/'.$post->id.'/video/'.$name)->assertNotFound();
        }
    }

    public function test_failed_transcodes_clean_up_and_keep_the_post_hidden(): void
    {
        $this->transcoder->fail = true;
        $this->actingAs($this->employer())->post(route('employer.posts.store'), $this->details(['kind' => 'video', 'video' => $this->mp4Upload()]));

        $post = Post::firstOrFail();
        $this->assertSame('failed', $post->media_status);
        $this->assertSame('failed', $post->video->status);
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->get(route('post.index'))->assertSee(__('ui.videoFailed'));
    }

    public function test_video_is_refused_when_too_long_or_when_ffmpeg_is_missing(): void
    {
        Queue::fake();
        $employer = $this->employer();
        $this->transcoder->duration = config('mdjob.video.max_duration_seconds') + 30;
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details(['kind' => 'video', 'video' => $this->mp4Upload()]))
            ->assertSessionHasErrors('video');

        $this->transcoder->duration = 20;
        $this->transcoder->isAvailable = false;
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details(['kind' => 'video', 'video' => $this->mp4Upload()]))
            ->assertSessionHasErrors('kind');
        $this->actingAs($employer)->get(route('employer.posts.create'))->assertOk()->assertDontSee(__('ui.postTypeVideo'));

        $this->assertSame(0, Post::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        Queue::assertNothingPushed();
    }

    public function test_non_video_files_are_rejected(): void
    {
        $this->actingAs($this->employer())->post(route('employer.posts.store'), $this->details([
            'kind' => 'video', 'video' => UploadedFile::fake()->createWithContent('clip.mp4', '<?php echo 1;'),
        ]))->assertSessionHasErrors('video');
        $this->assertSame(0, Post::count());
    }

    public function test_deleting_a_post_removes_its_media_files(): void
    {
        $employer = $this->employer();
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details(['kind' => 'video', 'video' => $this->mp4Upload()]));
        $this->actingAs($employer)->post(route('employer.posts.store'), $this->details([
            'kind' => 'gallery', 'images' => [UploadedFile::fake()->image('a.png', 400, 400), UploadedFile::fake()->image('b.png', 400, 400)],
        ]));
        $this->assertNotEmpty(Storage::disk('local')->allFiles());

        foreach (Post::all() as $post) {
            $this->actingAs($employer)->delete(route('employer.posts.destroy', $post))->assertRedirect();
        }
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->assertSame(0, PostMedia::count());
    }

    public function test_rendition_ladder_never_upscales(): void
    {
        $t = new VideoTranscoder;
        $this->assertSame([240, 360, 480, 720], array_column($t->ladder(1920, 1080), 'height'));
        $this->assertSame([240, 360], array_column($t->ladder(640, 360), 'height'));
        $this->assertSame([240, 360, 480], array_column($t->ladder(480, 854), 'height'), 'Portrait uses the short edge.');
        $this->assertSame([180], array_column($t->ladder(320, 180), 'height'), 'Tiny sources keep their own size.');
    }

    /** Runs the real ffmpeg pipeline when it is installed; skipped otherwise. */
    public function test_real_ffmpeg_transcode_produces_an_adaptive_ladder(): void
    {
        $this->app->forgetInstance(VideoTranscoder::class);
        $real = new VideoTranscoder;
        if (! $real->available()) {
            $this->markTestSkipped('ffmpeg/ffprobe not installed (set FFMPEG_BINARY / FFPROBE_BINARY).');
        }

        $dir = sys_get_temp_dir().'/mdjob-ffmpeg-'.bin2hex(random_bytes(4));
        mkdir($dir);
        $source = $dir.'/in.mp4';
        $made = Process::timeout(120)->run([config('mdjob.video.ffmpeg'), '-hide_banner', '-loglevel', 'error', '-y',
            '-f', 'lavfi', '-i', 'testsrc2=size=854x480:rate=30', '-f', 'lavfi', '-i', 'sine=frequency=440',
            '-t', '5', '-c:v', 'libx264', '-crf', '18', '-c:a', 'aac', $source]);
        $this->assertTrue($made->successful(), $made->errorOutput());

        try {
            $result = $real->transcode($source, $dir.'/out');
            $this->assertSame([240, 360, 480], array_column($result['renditions'], 'height'));
            foreach (['master.m3u8', '240p.m3u8', '360p.m3u8', '480p.m3u8', 'poster.jpg', 'fallback.mp4'] as $file) {
                $this->assertFileExists($dir.'/out/'.$file);
            }
            $this->assertFileDoesNotExist($dir.'/out/720p.m3u8');
            $master = file_get_contents($dir.'/out/master.m3u8');
            $this->assertStringContainsString('x240,CODECS', $master);
            foreach (glob($dir.'/out/*') as $file) {
                $this->assertMatchesRegularExpression(VideoTranscoder::SERVABLE, basename($file));
            }
            $this->assertLessThan(filesize($source), filesize($dir.'/out/fallback.mp4'));
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
