<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\EmployerVerificationSubmission;
use App\Models\JobListing;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $u = $request->user();

        return view('admin.dashboard', [
            'queues' => array_filter([
                ['Jobs awaiting review', JobListing::where('status', 'pending')->count(), 'admin.jobs.index', ['status' => 'pending'], 'jobs.moderate'],
                ['Posts awaiting review', Post::where('status', 'pending')->count(), 'admin.posts.index', ['status' => 'pending'], 'posts.moderate'],
                ['Open reports', Report::where('status', 'open')->count(), 'admin.reports.index', [], 'reports.manage'],
                ['Verification submissions', EmployerVerificationSubmission::where('status', 'pending')->count(), 'admin.employers.index', [], 'employers.verify'],
            ], fn ($q) => $u->can($q[4])),
            'totals' => [
                'Seekers' => User::where('account_type', 'seeker')->count(),
                'Employers' => User::where('account_type', 'employer')->count(),
                'Live jobs' => JobListing::live()->count(),
                'Applications' => Application::count(),
            ],
        ]);
    }
}
