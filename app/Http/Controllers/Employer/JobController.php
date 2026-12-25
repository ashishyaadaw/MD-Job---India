<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobListingRequest;
use App\Models\Category;
use App\Models\JobCentre;
use App\Models\JobListing;
use App\Services\JobListingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function create(Request $request, JobListingService $service): View
    {
        $this->authorize('create', JobListing::class);

        return $this->form(new JobListing([
            'country_code' => 'IN',
            'apply_mode' => 'online',
            'employment_type' => 'full_time',
            'vacancies' => 1,
            'contact_phone' => $request->user()->employerProfile?->contact_phone,
            'contact_email' => $request->user()->employerProfile?->contact_email,
        ]), $service->requiresReview($request->user()));
    }

    public function store(StoreJobListingRequest $request, JobListingService $service): RedirectResponse
    {
        $job = $service->save($request->user(), null, $request->listingData(), $request->listingScopes(), $request->listingSkills(), $request->submits());

        return redirect()->route('employer.dashboard')->with('status', $this->message($job));
    }

    public function edit(Request $request, JobListing $job, JobListingService $service): View
    {
        $this->authorize('update', $job);

        return $this->form($job->load(['skills', 'scopeRows']), $service->requiresReview($request->user()));
    }

    public function update(StoreJobListingRequest $request, JobListing $job, JobListingService $service): RedirectResponse
    {
        $job = $service->save($request->user(), $job, $request->listingData(), $request->listingScopes(), $request->listingSkills(), $request->submits());

        return redirect()->route('employer.dashboard')->with('status', $this->message($job));
    }

    public function close(Request $request, JobListing $job, JobListingService $service): RedirectResponse
    {
        $this->authorize('close', $job);
        $service->close($job, $request->user());

        return redirect()->route('employer.dashboard')->with('status', __('portal.jobClosed'));
    }

    private function form(JobListing $job, bool $requiresReview): View
    {
        return view('employer.jobs.form', [
            'job' => $job,
            'categories' => Category::active()->orderBy('sort_order')->get(),
            'centres' => JobCentre::where('is_published', true)->orderBy('id')->get(),
            'countries' => config('mdjob.countries'),
            'requiresReview' => $requiresReview,
            'scopes' => $job->exists ? $job->scopeKeys() : ['local'],
        ]);
    }

    private function message(JobListing $job): string
    {
        return match ($job->status) {
            'approved' => __('portal.jobLive'),
            'pending' => __('portal.jobPending'),
            default => __('portal.jobDraftSaved'),
        };
    }
}
