<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Services\Audit;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Privacy-limited oversight for support cases: status, timeline and parties.
 * No CV download, no cover note, no applicant contact details.
 */
class ApplicationController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), Application::STATUSES, true) ? $request->query('status') : null;
        $ref = trim((string) $request->query('job'));

        return view('admin.applications.index', [
            'status' => $status,
            'ref' => $ref,
            'applications' => Application::with(['jobListing:id,reference,title,employer_id', 'applicant:id,name'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->when($ref !== '', fn ($q) => $q->whereHas('jobListing', fn ($j) => $j->where('reference', strtoupper($ref))))
                ->latest('id')->paginate(30)->withQueryString(),
        ]);
    }

    public function show(Application $application): View
    {
        Audit::log('admin.application_viewed', $application);

        return view('admin.applications.show', [
            'application' => $application->load(['jobListing.employer.employerProfile', 'applicant:id,name,account_type,status', 'history.actor:id,name']),
        ]);
    }
}
