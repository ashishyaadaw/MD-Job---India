<?php

namespace App\View\Composers;

use App\Models\Agency;
use App\Models\GovtVacancy;
use App\Models\JobCentre;
use App\Models\JobListing;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Data shared by the public shell (side rail, drawer, right rail). Every
 * number is counted from persisted, publicly visible records. Attached to the
 * layout component only, so it runs once per page.
 */
class ShellComposer
{
    public function compose(View $view): void
    {
        $liveIds = JobListing::query()->live()->select('job_listings.id');

        $scopeCounts = DB::table('job_listing_scopes')
            ->whereIn('job_listing_id', $liveIds)
            ->select('scope', DB::raw('count(*) as total'))
            ->groupBy('scope')
            ->pluck('total', 'scope')
            ->all();

        $view->with('shell', [
            'scopeCounts' => $scopeCounts,
            'liveJobs' => JobListing::query()->live()->count(),
            'agencyCount' => Agency::published()->count(),
            'centreCount' => JobCentre::published()->count(),
            'upcomingGovt' => GovtVacancy::published()
                ->whereDate('last_date', '>=', now(config('app.display_timezone'))->toDateString())
                ->orderBy('last_date')->limit(4)->get(),
            'topAgencies' => Agency::published()->where('status', 'active')
                ->orderByDesc('rating')->orderBy('id')->limit(3)->get(),
            'hasDemo' => config('mdjob.demo_notice') && (
                JobListing::query()->live()->where('is_demo', true)->exists()
                || Agency::published()->where('is_demo', true)->exists()
            ),
        ]);
    }
}
