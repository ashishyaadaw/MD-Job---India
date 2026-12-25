<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Http\Controllers\ProfileController;
use App\Models\Application;
use App\Models\JobListing;
use App\Services\ApplicationService;
use App\Services\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ApplicationController extends Controller
{
    public function index(Request $request, JobListing $job): View
    {
        $this->authorize('viewApplications', $job);
        $status = $request->query('status');

        return view('employer.applications.index', [
            'job' => $job,
            'status' => $status,
            'applications' => $job->applications()
                ->with(['applicant:id,name', 'applicant.seekerProfile'])
                ->when(in_array($status, Application::STATUSES, true), fn ($q) => $q->where('status', $status))
                ->latest('submitted_at')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    public function show(Request $request, Application $application, ApplicationService $service): View
    {
        $this->authorizeOwner($request, $application);
        $service->markViewed($application, $request->user());

        $applicant = $application->applicant;

        return view('employer.applications.show', [
            'application' => $application->fresh(['jobListing', 'history']),
            // Only what an employer needs: no account e-mail or phone unless the seeker shared contact via the listing flow.
            'applicant' => [
                'name' => $applicant?->trashed() ? __('portal.deletedUser') : $applicant?->name,
                'headline' => $applicant?->seekerProfile?->headline,
                'city' => $applicant?->seekerProfile?->city,
                'qualification' => $applicant?->seekerProfile?->qualification,
                'experience_years' => $applicant?->seekerProfile?->experience_years,
                'phone' => $application->status !== 'withdrawn' && ! $applicant?->trashed() ? $applicant?->phone : null,
                'skills' => $applicant && ! $applicant->trashed() ? $applicant->skills()->pluck('name')->all() : [],
            ],
            'canDownloadCv' => $request->user()->can('downloadCv', $application) && $applicant?->cv()->exists(),
            'statuses' => Application::EMPLOYER_STATUSES,
        ]);
    }

    public function updateStatus(Request $request, Application $application, ApplicationService $service): RedirectResponse
    {
        $this->authorizeOwner($request, $application);
        $this->authorize('updateStatus', $application);
        $data = $request->validate([
            'status' => ['required', Rule::in(Application::EMPLOYER_STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $from = $application->status;
        $service->changeStatus($application, $data['status'], $request->user(), $data['note'] ?? null);
        Audit::log('application.status_changed', $application, ['status' => ['from' => $from, 'to' => $data['status']]]);

        return redirect()->route('employer.applications.show', $application)->with('status', __('portal.statusUpdated'));
    }

    public function cv(Request $request, Application $application): StreamedResponse
    {
        $this->authorizeOwner($request, $application);
        $this->authorize('downloadCv', $application);

        $cv = $application->applicant?->cv;
        abort_unless($cv && Storage::disk('local')->exists($cv->storage_key), 404);
        Audit::log('application.cv_downloaded', $application);

        return ProfileController::cvResponse($cv);
    }

    /** Another employer's application is reported as missing, not forbidden. */
    private function authorizeOwner(Request $request, Application $application): void
    {
        abort_unless($application->jobListing && $application->jobListing->employer_id === $request->user()->id, 404);
    }
}
