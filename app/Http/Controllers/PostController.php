<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\PostMedia;
use App\Services\VideoTranscoder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostController extends Controller
{
    /** The centre "Post" tab: explains the employer-only rule and lists the employer's own posts. */
    public function landing(Request $request): View
    {
        $user = $request->user();

        return view('posts.landing', [
            'myPosts' => $user?->isEmployer()
                ? $user->posts()->with(['author.employerProfile', 'jobListing', 'media'])->latest()->limit(20)->get()
                : collect(),
        ]);
    }

    public function show(Post $post): View
    {
        $this->authorize('view', $post);
        $post->load(['author.employerProfile', 'jobListing.employer', 'media']);

        return view('posts.show', ['post' => $post]);
    }

    /**
     * Serves post images from private storage. Published posts are public;
     * pending/rejected images are visible only to the author and moderators.
     */
    public function image(Post $post): StreamedResponse
    {
        $this->authorize('view', $post);
        abort_unless($post->image_path && Storage::disk('local')->exists($post->image_path), 404);

        return Storage::disk('local')->response($post->image_path, 'post-'.$post->id.'.jpg', [
            'Content-Type' => $post->image_mime ?: 'image/jpeg',
            'Cache-Control' => $post->isPublished() ? 'public, max-age=86400' : 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** One image of a gallery post. */
    public function galleryImage(Post $post, PostMedia $media): BinaryFileResponse
    {
        $this->authorize('view', $post);
        abort_unless($media->post_id === $post->id && $media->type === 'image', 404);

        return $this->privateFile($post, $media->path, 'image/jpeg', 86400);
    }

    /**
     * HLS playlists, segments, poster and MP4 fallback of a video post. Only
     * names produced by the transcoder are accepted, so no path can escape the
     * post's own folder. BinaryFileResponse honours Range requests, letting
     * players resume and seek without re-downloading.
     */
    public function video(Post $post, string $file): BinaryFileResponse
    {
        $this->authorize('view', $post);
        abort_unless(preg_match(VideoTranscoder::SERVABLE, $file) === 1, 404);
        $media = $post->video()->first();
        abort_unless($media && $media->isReady(), 404);

        [$type, $ttl] = match (pathinfo($file, PATHINFO_EXTENSION)) {
            'm3u8' => ['application/vnd.apple.mpegurl', 3600],
            'ts' => ['video/mp2t', 604800],
            'mp4' => ['video/mp4', 604800],
            default => ['image/jpeg', 604800],
        };

        return $this->privateFile($post, $media->path.'/'.$file, $type, $ttl);
    }

    private function privateFile(Post $post, string $path, string $type, int $ttl): BinaryFileResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        $response = response()->file($disk->path($path), [
            'Content-Type' => $type,
            'X-Content-Type-Options' => 'nosniff',
        ]);
        // BinaryFileResponse defaults to "public": set the directives explicitly so
        // media of unpublished posts never lands in a shared cache.
        if ($post->isPublished()) {
            $response->setPublic()->setMaxAge($ttl);
        } else {
            $response->setPrivate();
            $response->headers->addCacheControlDirective('no-store');
        }

        return $response;
    }

    public function toggleSave(Request $request, Post $post): RedirectResponse
    {
        $this->authorize('save', $post);
        $user = $request->user();
        if ($user->savedPosts()->whereKey($post->id)->exists()) {
            $user->savedPosts()->detach($post->id);
        } else {
            $user->savedPosts()->syncWithoutDetaching([$post->id => ['created_at' => now()]]);
        }

        return back()->with('status', __('ui.saved'));
    }
}
