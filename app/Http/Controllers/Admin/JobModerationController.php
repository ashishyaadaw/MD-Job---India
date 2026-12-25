<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JobListing;
use App\Models\ModerationDecision;
use App\Services\JobListingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JobModerationController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), JobListing::STATUSES, true) ? $request->query('status') : 'pending';

        return view('admin.jobs.index', [
            'status' => $status,
            'q' => (string) $request->query('q'),
            'jobs' => JobListing::with(['employer.employerProfile', 'category'])
                ->withCount('applications')
                ->where('status', $status)
                ->search($request->query('q'))
                ->orderBy($status === 'pending' ? 'submitted_at' : 'updated_at', $status === 'pending' ? 'asc' : 'desc')
                ->paginate(25)->withQueryString(),
            'counts' => JobListing::selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(JobListing $job): View
    {
        $job->load(['employer.employerProfile', 'category', 'centre', 'skills', 'scopeRows', 'reviewer:id,name']);

        return view('admin.jobs.show', [
            'job' => $job,
            'decisions' => ModerationDecision::with('moderator:id,name')
                ->where('subject_type', $job->getMorphClass())->where('subject_id', $job->id)->latest('id')->get(),
            'openReports' => $job->reports()->where('status', 'open')->count(),
        ]);
    }

    public function approve(Request $request, JobListing $job, JobListingService $service): RedirectResponse
    {
        abort_unless(in_array($job->status, ['pending', 'rejected'], true), 422, 'Only pending or rejected listings can be approved.');
        abort_unless($job->employer?->isActive(), 422, 'The employer account is not active.');
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $service->approve($job, $request->user(), $data['note'] ?? null);

        return redirect()->route('admin.jobs.index')->with('status', "Approved {$job->reference}.");
    }

    public function reject(Request $request, JobListing $job, JobListingService $service): RedirectResponse
    {
        abort_unless(in_array($job->status, ['pending', 'approved'], true), 422);
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000']]);
        $service->reject($job, $request->user(), $data['reason']);

        return redirect()->route('admin.jobs.index')->with('status', "Rejected {$job->reference}.");
    }

    public function status(Request $request, JobListing $job, JobListingService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['closed', 'expired'])],
            'reason' => ['required', 'string', 'max:1000'],
        ]);
        $service->forceStatus($job, $request->user(), $data['status'], $data['reason']);

        return back()->with('status', "Listing marked {$data['status']}.");
    }
}
