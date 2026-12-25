<?php

namespace App\Policies;

use App\Models\JobListing;
use App\Models\User;

class JobListingPolicy
{
    /** Live listings are public; owners and moderators can see the rest. */
    public function view(?User $user, JobListing $job): bool
    {
        if ($job->isLive()) {
            return true;
        }
        if (! $user) {
            return false;
        }

        return $job->employer_id === $user->id || $user->hasPermission('jobs.moderate');
    }

    public function create(User $user): bool
    {
        return $user->isEmployer() && $user->isActive() && $user->hasVerifiedIdentity() && $user->employerProfile !== null;
    }

    public function update(User $user, JobListing $job): bool
    {
        return $this->create($user)
            && $job->employer_id === $user->id
            && in_array($job->status, ['draft', 'pending', 'approved', 'rejected'], true);
    }

    public function close(User $user, JobListing $job): bool
    {
        return $job->employer_id === $user->id && $user->isActive() && in_array($job->status, ['draft', 'pending', 'approved', 'rejected'], true);
    }

    public function viewApplications(User $user, JobListing $job): bool
    {
        return $user->isEmployer() && $user->isActive() && $job->employer_id === $user->id;
    }

    public function save(User $user, JobListing $job): bool
    {
        return $user->isSeeker() && $user->isActive() && $user->hasVerifiedIdentity() && $job->isLive();
    }

    public function apply(User $user, JobListing $job): bool
    {
        return $user->isSeeker() && $user->isActive() && $user->hasVerifiedIdentity()
            && $job->isLive() && $job->employer_id !== $user->id;
    }

    /** Employer contact details are shown to signed-in, verified users only. */
    public function viewContact(?User $user, JobListing $job): bool
    {
        return $user !== null && $user->isActive() && $user->hasVerifiedIdentity();
    }

    public function report(User $user, JobListing $job): bool
    {
        return $user->isActive() && $job->employer_id !== $user->id;
    }
}
