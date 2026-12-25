<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Category;
use App\Models\FeaturedSlide;
use App\Models\GovtVacancy;
use App\Models\JobCentre;
use App\Models\JobListing;
use App\Models\Post;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $today = now(config('app.display_timezone'))->toDateString();

        return view('home', [
            'slides' => FeaturedSlide::active()->get(),
            'liveJobs' => JobListing::query()->live()->count(),
            'agencyCount' => Agency::published()->count(),
            'centreCount' => JobCentre::published()->count(),
            'nearbyCategories' => Category::active()->where('is_nearby', true)->get(),
            'trending' => JobListing::query()->live()->inScope('local')
                ->with(['category', 'employer.employerProfile'])
                ->orderByDesc('published_at')->limit(4)->get(),
            'govt' => GovtVacancy::published()->whereDate('last_date', '>=', $today)
                ->orderBy('last_date')->limit(5)->get(),
            'centres' => JobCentre::published()
                ->withCount(['jobListings as open_jobs_count' => fn ($q) => $q->live()])
                ->orderBy('id')->limit(5)->get(),
            'posts' => Post::query()->published()
                ->with(['author.employerProfile', 'jobListing.employer', 'media'])
                ->orderByDesc('published_at')->paginate(10),
        ]);
    }
}
