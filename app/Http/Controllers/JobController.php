<?php

namespace App\Http\Controllers;

use App\Models\JobListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index(): View
    {
        return view('jobs.index');
    }

    public function show(Request $request, JobListing $job): View
    {
        $this->authorize('view', $job);

        $job->load(['category', 'centre', 'skills', 'employer.employerProfile']);
        $user = $request->user();
        $application = $user?->isSeeker()
            ? $user->applications()->where('job_listing_id', $job->id)->first()
            : null;

        return view('jobs.show', [
            'job' => $job,
            'application' => $application,
            'canSeeContact' => $user?->can('viewContact', $job) ?? false,
        ]);
    }

    /** No-JS fallback for the Livewire bookmark button. */
    public function toggleSave(Request $request, JobListing $job): RedirectResponse
    {
        $this->authorize('save', $job);
        $user = $request->user();

        if ($user->savedJobs()->whereKey($job->id)->exists()) {
            $user->savedJobs()->detach($job->id);
        } else {
            $user->savedJobs()->syncWithoutDetaching([$job->id => ['created_at' => now()]]);
        }

        return back()->with('status', __('ui.saved'));
    }
}
