<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\EmployerProfile;
use App\Models\EmployerVerificationSubmission;
use App\Services\Audit;
use App\Services\EmployerVerificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EmployerVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['pending', 'approved', 'rejected'], true) ? $request->query('status') : 'pending';

        return view('admin.employers.index', [
            'status' => $status,
            'submissions' => EmployerVerificationSubmission::with('employerProfile.user:id,name,status')
                ->where('status', $status)->oldest()->paginate(25)->withQueryString(),
            'profiles' => EmployerProfile::with('user:id,name,status')
                ->when($request->query('q'), fn ($q, $term) => $q->where('handle', 'like', '%'.addcslashes($term, '%_\\').'%')
                    ->orWhere('organization_name', 'like', '%'.addcslashes($term, '%_\\').'%'))
                ->latest('id')->limit(25)->get(),
        ]);
    }

    public function show(EmployerVerificationSubmission $submission): View
    {
        $submission->load(['employerProfile.user', 'submitter:id,name', 'reviewer:id,name']);
        $licence = $submission->licence_number;

        return view('admin.employers.show', [
            'submission' => $submission,
            'profile' => $submission->employerProfile,
            // Cross-reference the staff-maintained agency register; a match is a hint for the reviewer, not a decision.
            'agencyMatch' => $licence ? Agency::whereRaw('UPPER(REPLACE(licence_number, " ", "")) = ?', [strtoupper(str_replace(' ', '', $licence))])->first() : null,
        ]);
    }

    public function decide(Request $request, EmployerVerificationSubmission $submission, EmployerVerificationService $service): RedirectResponse
    {
        abort_unless($submission->status === 'pending', 422, 'This submission was already decided.');
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['required_if:decision,reject', 'nullable', 'string', 'max:1000'],
            'verified_licence_number' => ['nullable', 'string', 'max:80'],
        ]);
        $service->decide($submission, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null, $data['verified_licence_number'] ?? null);

        return redirect()->route('admin.employers.index')->with('status', 'Decision recorded.');
    }

    public function document(EmployerVerificationSubmission $submission): StreamedResponse
    {
        abort_unless($submission->document_path && Storage::disk('local')->exists($submission->document_path), 404);
        Audit::log('employer.verification_document_viewed', $submission);

        return Storage::disk('local')->download($submission->document_path, $submission->document_original_name ?: 'document', [
            'Content-Type' => $submission->document_mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    /** Direct status change (e.g. revoke a verified badge after a fraud report). */
    public function setStatus(Request $request, EmployerProfile $profile, EmployerVerificationService $service): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['unverified', 'verified', 'rejected'])],
            'note' => ['required', 'string', 'max:1000'],
            'verified_licence_number' => ['nullable', 'string', 'max:80'],
        ]);
        $service->setStatus($profile, $request->user(), $data['status'], $data['note'], $data['verified_licence_number'] ?? null);

        return back()->with('status', 'Verification status updated.');
    }
}
