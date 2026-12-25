<?php

namespace App\Http\Controllers\Employer;

use App\Exceptions\MediaRejected;
use App\Http\Controllers\Controller;
use App\Http\Requests\StorePostRequest;
use App\Models\Post;
use App\Services\PostService;
use App\Services\VideoTranscoder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PostController extends Controller
{
    public function create(Request $request): View
    {
        $this->authorize('create', Post::class);

        return view('employer.posts.create', [
            'jobs' => $request->user()->jobListings()->whereIn('status', ['approved', 'pending'])->latest()->get(['id', 'title', 'reference']),
            'requiresReview' => app(PostService::class)->requiresReview($request->user()),
            'videoEnabled' => app(VideoTranscoder::class)->available(),
        ]);
    }

    public function store(StorePostRequest $request, PostService $posts): RedirectResponse
    {
        try {
            $post = $posts->create($request->user(), $request->validated(), $request->file('image'),
                array_values($request->file('images') ?? []), $request->file('video'));
        } catch (MediaRejected $e) {
            Log::info('post.media_rejected', ['user_id' => $request->user()->id, 'field' => $e->field]);

            return back()->withInput()->withErrors([$e->field => $e->getMessage()]);
        }

        if ($post->media_status === 'processing') {
            return redirect()->route('post.index')->with('status', __('ui.videoProcessing'));
        }

        return redirect()->route('post.index')
            ->with('status', $post->status === 'published' ? __('ui.published') : __('ui.postPending'));
    }

    public function destroy(Request $request, Post $post, PostService $posts): RedirectResponse
    {
        $this->authorize('delete', $post);
        $posts->delete($post, $request->user());

        return redirect()->route('post.index')->with('status', __('ui.delete'));
    }
}
