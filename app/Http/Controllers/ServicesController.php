<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\GovtVacancy;
use App\Models\JobCentre;
use App\Models\VerificationRecord;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ServicesController extends Controller
{
    public function index(): View
    {
        return view('services.index');
    }

    public function show(Request $request, string $service): View
    {
        return match ($service) {
            'cv' => view('services.cv'),
            'verifier' => view('services.verifier', [
                'samples' => VerificationRecord::published()->where('is_demo', true)->orderBy('id')->limit(4)->pluck('reference')->all(),
            ]),
            'licence' => $this->licence($request),
            'centres' => view('services.centres', [
                'centres' => JobCentre::published()
                    ->withCount(['jobListings as open_jobs_count' => fn ($q) => $q->live()])
                    ->orderBy('id')->paginate(20),
            ]),
            'govt' => $this->govt($request),
        };
    }

    private function licence(Request $request): View
    {
        $onlyActive = $request->query('status') === 'active';

        return view('services.licence', [
            'onlyActive' => $onlyActive,
            'agencies' => Agency::published()
                ->when($onlyActive, fn ($q) => $q->where('status', 'active'))
                ->orderByRaw('rating is null')->orderByDesc('rating')->orderBy('id')
                ->paginate(20)->withQueryString(),
        ]);
    }

    private function govt(Request $request): View
    {
        $level = in_array($request->query('level'), ['central', 'state'], true) ? $request->query('level') : null;
        $today = now(config('app.display_timezone'))->toDateString();

        $query = GovtVacancy::published()->when($level, fn ($q) => $q->where('level', $level));

        return view('services.govt', [
            'level' => $level,
            'open' => (clone $query)->whereDate('last_date', '>=', $today)->orderBy('last_date')->get(),
            'closed' => (clone $query)->whereDate('last_date', '<', $today)->orderByDesc('last_date')->limit(10)->get(),
        ]);
    }
}
