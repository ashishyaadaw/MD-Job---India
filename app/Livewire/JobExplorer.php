<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\JobCentre;
use App\Models\JobListing;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Jobs explorer: scope tabs, country/centre/category chips, sort and search.
 * Every filter is applied in SQL on the server and results are paginated; URL
 * parameters are whitelisted before use.
 */
class JobExplorer extends Component
{
    use WithPagination;

    #[Url]
    public string $scope = 'local';

    #[Url]
    public string $category = '';

    #[Url]
    public string $country = '';

    #[Url]
    public string $centre = '';

    #[Url]
    public string $sort = 'recent';

    #[Url]
    public string $q = '';

    public function mount(): void
    {
        $this->sanitize();
    }

    public function updated(): void
    {
        $this->sanitize();
        $this->resetPage();
    }

    public function setScope(string $scope): void
    {
        $this->scope = $scope;
        $this->category = '';
        if ($scope !== 'centre') {
            $this->centre = '';
        }
        if ($scope !== 'country') {
            $this->country = '';
        }
        $this->updated();
    }

    public function clearSearch(): void
    {
        $this->q = '';
        $this->updated();
    }

    private function sanitize(): void
    {
        if (! in_array($this->scope, JobListing::SCOPES, true)) {
            $this->scope = 'local';
        }
        if (! in_array($this->sort, ['recent', 'near', 'salary'], true)) {
            $this->sort = 'recent';
        }
        $this->q = mb_substr(trim($this->q), 0, 100);
        if ($this->country !== '' && ! array_key_exists($this->country, config('mdjob.countries'))) {
            $this->country = '';
        }
        $this->category = preg_match('/^[a-z0-9_-]{1,40}$/', $this->category) ? $this->category : '';
        $this->centre = preg_match('/^\d{1,10}$/', $this->centre) ? $this->centre : '';
    }

    public function render()
    {
        $base = JobListing::query()->live()->inScope($this->scope);

        $query = (clone $base)
            ->with(['category', 'employer.employerProfile'])
            ->search($this->q);

        if ($this->scope === 'country' && $this->country !== '') {
            $query->where('country_code', $this->country);
        }
        if ($this->scope === 'centre' && $this->centre !== '') {
            $query->where('job_centre_id', (int) $this->centre);
        }
        if ($this->category !== '') {
            $query->whereHas('category', fn ($c) => $c->where('key', $this->category));
        }

        match ($this->sort) {
            'near' => $query->orderByRaw('distance_km is null')->orderBy('distance_km'),
            'salary' => $query->orderByRaw('salary_max_monthly is null')->orderByDesc('salary_max_monthly'),
            default => $query->orderByDesc('published_at'),
        };
        $query->orderByDesc('job_listings.id');

        // Category chips: only categories that have live jobs in this scope.
        $categoryIds = (clone $base)->select('category_id')->distinct()->pluck('category_id');
        $categories = Category::active()->whereIn('id', $categoryIds)->get();

        $countries = $this->scope === 'country'
            ? DB::table('job_listings')->whereIn('id', (clone $base)->select('job_listings.id'))
                ->distinct()->pluck('country_code')->all()
            : [];

        return view('livewire.job-explorer', [
            'jobs' => $query->paginate(12),
            'categories' => $categories,
            'countries' => array_values(array_filter($countries, fn ($c) => $c !== 'IN')),
            'centres' => $this->scope === 'centre' ? JobCentre::published()->orderBy('id')->get() : collect(),
            'activeCentre' => $this->centre !== '' ? JobCentre::published()->find((int) $this->centre) : null,
        ]);
    }
}
