<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\JobListing;
use App\Services\ApplicationService;
use App\Services\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function create(Request $request, JobListing $job): View|RedirectResponse
    {
        $this->authorize('apply', $job);
        $user = $request->user();

        $existing = $user->applications()->where('job_listing_id', $job->id)->first();
        if ($existing) {
            return redirect()->route('applications.show', $existing)->with('status', __('ui.alreadyApplied'));
        }

        return view('applications.create', [
            'job' => $job->load(['centre', 'employer.employerProfile']),
            'hasCv' => $user->cv()->exists(),
        ]);
    }

    public function store(Request $request, JobListing $job, ApplicationService $service): RedirectResponse
    {
        $this->authorize('apply', $job);
        $data = $request->validate([
            'cover_note' => ['nullable', 'string', 'max:1000'],
            'share_cv' => ['nullable', 'boolean'],
        ]);

        $result = $service->apply($request->user(), $job, $data['cover_note'] ?? null, (bool) ($data['share_cv'] ?? false));
        $application = $result['application'];

        if (! $result['created']) {
            return redirect()->route('applications.show', $application)->with('status', __('ui.alreadyApplied'));
        }

        Audit::log('application.submitted', $application, ['job' => $job->reference, 'type' => $application->type, 'share_cv' => $application->share_cv]);

        return redirect()->route('applications.show', $application)
            ->with('status', $application->type === 'online' ? __('ui.applicationSent') : __('ui.interestRecorded'));
    }

    public function show(Request $request, Application $application): View
    {
        abort_unless($application->user_id === $request->user()->id, 404);

        return view('applications.show', [
            'application' => $application->load(['jobListing.employer.employerProfile', 'jobListing.centre', 'history']),
        ]);
    }

    public function withdraw(Request $request, Application $application, ApplicationService $service): RedirectResponse
    {
        abort_unless($application->user_id === $request->user()->id, 404);
        $this->authorize('withdraw', $application);

        $service->changeStatus($application, 'withdrawn', $request->user(), null);
        $application->forceFill(['share_cv' => false])->save();
        Audit::log('application.withdrawn', $application);

        return redirect()->route('applications.show', $application)->with('status', __('portal.withdrawn'));
    }
}
