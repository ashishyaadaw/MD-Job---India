<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use App\Models\Post;
use App\Services\PendingAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * A guest pressed save / apply / create post. Remember the intent (type + id
 * only) in the server session and send them to sign in. Signed-in users are
 * routed straight to the real, authorised action.
 */
class IntentController extends Controller
{
    public function __invoke(Request $request, PendingAction $pending): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(PendingAction::TYPES)],
            'id' => ['nullable', 'integer', 'min:1'],
        ]);

        $id = $data['id'] ?? null;
        $exists = match ($data['type']) {
            'save_job', 'apply_job' => $id && JobListing::query()->live()->whereKey($id)->exists(),
            'save_post' => $id && Post::query()->published()->whereKey($id)->exists(),
            'compose_post' => true,
        };
        abort_unless($exists, 404);

        if ($request->user()) {
            return match ($data['type']) {
                'apply_job' => redirect()->route('jobs.apply.create', JobListing::findOrFail($id)),
                'compose_post' => redirect()->route('employer.posts.create'),
                default => back(),
            };
        }

        $pending->remember($data['type'], $id);
        $reason = $data['type'] === 'compose_post' ? 'employerOnlyDesc' : 'signInToContinue';

        return redirect()->route('login')->with('auth_reason', $reason);
    }
}
