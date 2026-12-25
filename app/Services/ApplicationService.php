<?php

namespace App\Services;

use App\Models\Application;
use App\Models\JobListing;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ApplicationService
{
    /**
     * Creates an application exactly once per (job, seeker). A concurrent
     * duplicate hits the unique index and returns the existing record.
     *
     * @return array{application: Application, created: bool}
     */
    public function apply(User $seeker, JobListing $job, ?string $coverNote, bool $shareCv): array
    {
        $existing = Application::where('job_listing_id', $job->id)->where('user_id', $seeker->id)->first();
        if ($existing) {
            return ['application' => $existing, 'created' => false];
        }

        try {
            $application = DB::transaction(function () use ($seeker, $job, $coverNote, $shareCv) {
                $app = new Application([
                    'cover_note' => $coverNote,
                    'share_cv' => $shareCv && $seeker->cv()->exists(),
                ]);
                $app->job_listing_id = $job->id;
                $app->user_id = $seeker->id;
                $app->type = $job->apply_mode === 'online' ? 'online' : 'interest';
                $app->status = 'submitted';
                $app->submitted_at = now();
                $app->status_changed_at = now();
                $app->save();
                $app->history()->create(['to_status' => 'submitted', 'actor_id' => $seeker->id, 'created_at' => now()]);

                return $app;
            });
        } catch (QueryException $e) {
            // Unique constraint race: another request created it first.
            $existing = Application::where('job_listing_id', $job->id)->where('user_id', $seeker->id)->first();
            if ($existing) {
                return ['application' => $existing, 'created' => false];
            }
            throw $e;
        }

        return ['application' => $application, 'created' => true];
    }

    public function changeStatus(Application $application, string $to, User $actor, ?string $note = null): void
    {
        if (! in_array($to, Application::STATUSES, true)) {
            throw new InvalidArgumentException('Unknown status.');
        }
        if ($application->status === $to || $application->status === 'withdrawn') {
            return;
        }

        DB::transaction(function () use ($application, $to, $actor, $note) {
            $from = $application->status;
            $application->forceFill(['status' => $to, 'status_changed_at' => now()])->save();
            $application->history()->create([
                'from_status' => $from,
                'to_status' => $to,
                'actor_id' => $actor->id,
                'note' => $note,
                'created_at' => now(),
            ]);
        });
    }

    /** Opening an application marks it "viewed" the first time. */
    public function markViewed(Application $application, User $employer): void
    {
        if ($application->status === 'submitted') {
            $this->changeStatus($application, 'viewed', $employer);
        }
    }
}
