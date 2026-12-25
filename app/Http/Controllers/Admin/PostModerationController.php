<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Services\PostService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PostModerationController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['pending', 'published', 'rejected', 'removed'], true) ? $request->query('status') : 'pending';

        return view('admin.posts.index', [
            'status' => $status,
            'posts' => Post::withTrashed()->with(['author.employerProfile', 'jobListing', 'media'])
                ->where('status', $status)->latest('id')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(int $post): View
    {
        return view('admin.posts.show', ['post' => Post::withTrashed()->with(['author.employerProfile', 'jobListing', 'media'])->findOrFail($post)]);
    }

    public function moderate(Request $request, int $post, PostService $service): RedirectResponse
    {
        $model = Post::withTrashed()->findOrFail($post);
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected', 'removed', 'restored'])],
            'reason' => ['required_unless:decision,approved,restored', 'nullable', 'string', 'max:1000'],
        ]);
        $service->moderate($model, $request->user(), $data['decision'], $data['reason'] ?? null);

        return redirect()->route('admin.posts.index', ['status' => $model->status === 'published' ? 'published' : 'pending'])->with('status', 'Post '.$data['decision'].'.');
    }
}
