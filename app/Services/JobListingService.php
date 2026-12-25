<?php

namespace App\Services;

use App\Models\JobListing;
use App\Models\ModerationDecision;
use App\Models\User;
use App\Support\Loc;
use Illuminate\Support\Facades\DB;

/**
 * Employer-side lifecycle of a listing: draft → pending → approved, with
 * re-moderation when an approved listing changes materially.
 */
class JobListingService
{
    public function __construct(private readonly Settings $settings) {}

    /**
     * @param  array<string,mixed>  $data  validated attributes (fillable fields)
     * @param  list<string>  $scopes
     * @param  list<array<string,string>>  $skills
     */
    public function save(User $employer, ?JobListing $job, array $data, array $scopes, array $skills, bool $submit): JobListing
    {
        return DB::transaction(function () use ($employer, $job, $data, $scopes, $skills, $submit) {
            $isNew = $job === null;
            $job ??= new JobListing;
            $before = $isNew ? [] : $this->snapshot($job);

            $job->fill($data);
            if ($isNew) {
                $job->employer_id = $employer->id;
            }

            $wasApproved = ! $isNew && $job->getOriginal('status') === 'approved';
            $material = $isNew || $job->isDirty(JobListing::MATERIAL_FIELDS) || $this->skillsChanged($job, $skills);

            if ($submit) {
                if ($wasApproved && ! $material) {
                    // Non-material edits (e.g. vacancy count) keep the listing live.
                } elseif ($this->requiresReview($employer)) {
                    $job->status = 'pending';
                    $job->submitted_at = now();
                    $job->rejection_reason = null;
                } else {
                    $this->publish($job);
                }
            } elseif ($isNew || in_array($job->status, ['draft', 'rejected'], true)) {
                $job->status = 'draft';
            }

            $job->save();
            $job->syncScopes($scopes);
            $job->syncSkills($skills);
            $job->refreshSearchText();

            Audit::log($isNew ? 'job.created' : 'job.updated', $job, [
                'status' => $job->status,
                'changes' => $isNew ? [] : Audit::diff($before, $this->snapshot($job), ['status', 'employment_type', 'apply_mode', 'vacancies', 'country_code']),
            ], $employer->id);

            return $job;
        });
    }

    public function close(JobListing $job, User $actor): void
    {
        $job->forceFill(['status' => 'closed', 'closed_at' => now()])->save();
        Audit::log('job.closed', $job, [], $actor->id);
    }

    public function requiresReview(User $employer): bool
    {
        if (! $this->settings->get('jobs_require_review')) {
            return false;
        }

        return ! ($this->settings->get('verified_employers_bypass_review') && $employer->isVerifiedEmployer());
    }

    // ------------------------------------------------------------- moderation

    public function approve(JobListing $job, User $moderator, ?string $note = null): void
    {
        DB::transaction(function () use ($job, $moderator, $note) {
            $from = $job->status;
            $this->publish($job);
            $job->forceFill(['reviewed_at' => now(), 'reviewed_by' => $moderator->id, 'rejection_reason' => null])->save();
            $this->decide($job, $moderator, 'approved', $note);
            Audit::log('job.approved', $job, ['status' => ['from' => $from, 'to' => 'approved']], $moderator->id);
        });
    }

    public function reject(JobListing $job, User $moderator, string $reason): void
    {
        DB::transaction(function () use ($job, $moderator, $reason) {
            $from = $job->status;
            $job->forceFill([
                'status' => 'rejected',
                'rejection_reason' => $reason,
                'reviewed_at' => now(),
                'reviewed_by' => $moderator->id,
            ])->save();
            $this->decide($job, $moderator, 'rejected', $reason);
            Audit::log('job.rejected', $job, ['status' => ['from' => $from, 'to' => 'rejected'], 'reason' => $reason], $moderator->id);
        });
    }

    public function forceStatus(JobListing $job, User $moderator, string $status, string $reason): void
    {
        DB::transaction(function () use ($job, $moderator, $status, $reason) {
            $from = $job->status;
            $job->status = $status;
            if ($status === 'closed') {
                $job->closed_at = now();
            }
            if ($status === 'expired') {
                $job->expires_at = now();
            }
            $job->forceFill(['reviewed_at' => now(), 'reviewed_by' => $moderator->id])->save();
            $this->decide($job, $moderator, $status, $reason);
            Audit::log('job.'.$status, $job, ['status' => ['from' => $from, 'to' => $status], 'reason' => $reason], $moderator->id);
        });
    }

    /** Marks approved listings past their expiry date as expired. */
    public function expireDue(): int
    {
        return JobListing::query()
            ->where('status', 'approved')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);
    }

    private function publish(JobListing $job): void
    {
        $job->status = 'approved';
        $job->published_at ??= now();
        if (! $job->expires_at || $job->expires_at->isPast()) {
            $job->expires_at = now()->addDays($this->settings->get('default_job_lifetime_days'));
        }
    }

    private function decide(JobListing $job, User $moderator, string $decision, ?string $reason): void
    {
        ModerationDecision::create([
            'moderator_id' => $moderator->id,
            'subject_type' => $job->getMorphClass(),
            'subject_id' => $job->id,
            'decision' => $decision,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }

    /** @param list<array<string,string>> $skills */
    private function skillsChanged(JobListing $job, array $skills): bool
    {
        $current = $job->skills->map(fn ($s) => $s->name->toArray())->values()->all();
        $incoming = array_values(array_filter(array_map(fn ($s) => Loc::make($s)->toArray(), $skills)));

        return json_encode($current) !== json_encode($incoming);
    }

    /** @return array<string,mixed> */
    private function snapshot(JobListing $job): array
    {
        return $job->only(['status', 'employment_type', 'apply_mode', 'vacancies', 'country_code']);
    }
}
