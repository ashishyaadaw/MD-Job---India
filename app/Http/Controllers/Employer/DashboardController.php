<?php

namespace App\Http\Controllers\Employer;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\JobListing;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('employerProfile');
        $status = $request->query('status');

        $jobs = $user->jobListings()
            ->with('category')
            ->withCount(['applications', 'applications as new_applications_count' => fn ($q) => $q->where('status', 'submitted')])
            ->when(in_array($status, ['draft', 'pending', 'approved', 'rejected', 'closed', 'expired'], true), fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('employer.dashboard', [
            'user' => $user,
            'profile' => $user->employerProfile,
            'jobs' => $jobs,
            'status' => $status,
            'stats' => [
                'live' => $user->jobListings()->live()->count(),
                'pending' => $user->jobListings()->where('status', 'pending')->count(),
                'applications' => Application::whereIn('job_listing_id', $user->jobListings()->select('id'))->count(),
                'new' => Application::whereIn('job_listing_id', $user->jobListings()->select('id'))->where('status', 'submitted')->count(),
            ],
            'canPost' => $user->can('create', JobListing::class),
        ]);
    }
}
