<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Per-request lookup of what the signed-in seeker has saved/applied to, so job
 * and post cards render their state from the database without N+1 queries.
 */
class ViewerState
{
    private ?array $savedJobs = null;

    private ?array $savedPosts = null;

    private ?array $applied = null;

    public function savedJob(int $id): bool
    {
        return isset($this->load('savedJobs')[$id]);
    }

    public function savedPost(int $id): bool
    {
        return isset($this->load('savedPosts')[$id]);
    }

    public function applied(int $jobId): bool
    {
        return isset($this->load('applied')[$jobId]);
    }

    private function load(string $which): array
    {
        if ($this->$which !== null) {
            return $this->$which;
        }
        $user = auth()->user();
        if (! $user || ! $user->isSeeker()) {
            return $this->$which = [];
        }

        $ids = match ($which) {
            'savedJobs' => DB::table('saved_jobs')->where('user_id', $user->id)->pluck('job_listing_id'),
            'savedPosts' => DB::table('saved_posts')->where('user_id', $user->id)->pluck('post_id'),
            'applied' => DB::table('applications')->where('user_id', $user->id)->where('status', '!=', 'withdrawn')->pluck('job_listing_id'),
        };

        return $this->$which = array_fill_keys($ids->all(), true);
    }
}
