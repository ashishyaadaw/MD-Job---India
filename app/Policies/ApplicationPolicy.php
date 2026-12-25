<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $application->user_id === $user->id || $this->isJobOwner($user, $application);
    }

    public function updateStatus(User $user, Application $application): bool
    {
        return $this->isJobOwner($user, $application) && $application->status !== 'withdrawn';
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $application->user_id === $user->id
            && in_array($application->status, ['submitted', 'viewed', 'shortlisted'], true);
    }

    /** Employers may download a CV only if the seeker chose to share it with this application. */
    public function downloadCv(User $user, Application $application): bool
    {
        return $this->isJobOwner($user, $application)
            && $application->share_cv
            && $application->status !== 'withdrawn';
    }

    private function isJobOwner(User $user, Application $application): bool
    {
        return $user->isEmployer() && $user->isActive()
            && $application->jobListing && $application->jobListing->employer_id === $user->id;
    }
}
