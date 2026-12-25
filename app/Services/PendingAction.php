<?php

namespace App\Services;

use App\Models\JobListing;
use App\Models\Post;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Remembers what a guest was trying to do (save / apply / compose) in the
 * server-side session, then resumes it after sign-in. Only a type and an id
 * are stored; on resume the target is re-loaded and every authorisation and
 * validation check runs again. Nothing from the client is replayed.
 */
class PendingAction
{
    private const KEY = 'pending_action';

    public const TYPES = ['save_job', 'save_post', 'apply_job', 'compose_post'];

    public function remember(string $type, ?int $id = null): void
    {
        if (! in_array($type, self::TYPES, true)) {
            return;
        }
        session()->put(self::KEY, ['type' => $type, 'id' => $id, 'at' => now()->timestamp]);
    }

    public function forget(): void
    {
        session()->forget(self::KEY);
    }

    /** @return array{type:string,id:?int,at:int}|null */
    public function peek(): ?array
    {
        $a = session()->get(self::KEY);
        if (! is_array($a) || ! isset($a['type'], $a['at'])) {
            return null;
        }
        if (now()->timestamp - (int) $a['at'] > config('mdjob.pending_action_ttl_minutes') * 60) {
            $this->forget();

            return null;
        }

        return $a;
    }

    /**
     * Runs the remembered action for a fully onboarded user.
     *
     * @return array{redirect:string, message?:string}|null
     */
    public function resume(User $user): ?array
    {
        $action = $this->peek();
        $this->forget();
        if (! $action) {
            return null;
        }

        switch ($action['type']) {
            case 'save_job':
                $job = JobListing::query()->live()->find($action['id']);
                if (! $job || Gate::forUser($user)->denies('save', $job)) {
                    return null;
                }
                $user->savedJobs()->syncWithoutDetaching([$job->id => ['created_at' => now()]]);

                return ['redirect' => route('jobs.show', $job), 'message' => __('ui.saved')];

            case 'save_post':
                $post = Post::query()->published()->find($action['id']);
                if (! $post || Gate::forUser($user)->denies('save', $post)) {
                    return null;
                }
                $user->savedPosts()->syncWithoutDetaching([$post->id => ['created_at' => now()]]);

                return ['redirect' => route('posts.show', $post), 'message' => __('ui.saved')];

            case 'apply_job':
                $job = JobListing::query()->live()->find($action['id']);
                if (! $job || Gate::forUser($user)->denies('apply', $job)) {
                    return $job ? ['redirect' => route('jobs.show', $job)] : null;
                }

                // Applying needs an explicit confirmation, so resume at the apply step.
                return ['redirect' => route('jobs.apply.create', $job)];

            case 'compose_post':
                if (Gate::forUser($user)->allows('create', Post::class)) {
                    return ['redirect' => route('employer.posts.create')];
                }

                return ['redirect' => route('post.index')];
        }

        return null;
    }
}
