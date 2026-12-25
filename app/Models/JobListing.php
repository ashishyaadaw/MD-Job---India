<?php

namespace App\Models;

use App\Casts\AsLoc;
use App\Support\Loc;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JobListing extends Model
{
    use HasFactory, SoftDeletes;

    public const SCOPES = ['local', 'national', 'country', 'centre'];

    public const EMPLOYMENT_TYPES = ['full_time', 'part_time', 'contract', 'daily_wage', 'govt'];

    public const APPLY_MODES = ['online', 'walkin', 'centre'];

    public const STATUSES = ['draft', 'pending', 'approved', 'rejected', 'closed', 'expired'];

    /** Fields whose change sends an approved listing back to moderation. */
    public const MATERIAL_FIELDS = [
        'title', 'description', 'category_id', 'employment_type', 'salary_label', 'salary_min_monthly',
        'salary_max_monthly', 'apply_mode', 'contact_phone', 'contact_email', 'city', 'state',
        'country_code', 'qualification', 'experience', 'job_centre_id', 'walkin_details',
    ];

    /** Employer-editable fields. Status/moderation/reference fields are never mass assigned. */
    protected $fillable = [
        'category_id', 'job_centre_id', 'title', 'description', 'employment_type', 'city', 'state',
        'country_code', 'distance_km', 'salary_label', 'salary_min_monthly', 'salary_max_monthly',
        'vacancies', 'qualification', 'experience', 'fresher_friendly', 'apply_mode', 'contact_phone',
        'contact_email', 'walkin_details', 'expires_at',
    ];

    protected $hidden = ['search_text'];

    protected function casts(): array
    {
        return [
            'title' => AsLoc::class,
            'description' => AsLoc::class,
            'city' => AsLoc::class,
            'state' => AsLoc::class,
            'salary_label' => AsLoc::class,
            'qualification' => AsLoc::class,
            'experience' => AsLoc::class,
            'distance_km' => 'float',
            'fresher_friendly' => 'boolean',
            'licence_supported' => 'boolean',
            'is_demo' => 'boolean',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $job) {
            if (! $job->reference) {
                do {
                    $ref = 'MDJ-'.Str::upper(Str::random(6));
                } while (self::withTrashed()->where('reference', $ref)->exists());
                $job->reference = $ref;
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    // ---------------------------------------------------------------- relations

    public function employer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employer_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function centre(): BelongsTo
    {
        return $this->belongsTo(JobCentre::class, 'job_centre_id');
    }

    public function skills(): HasMany
    {
        return $this->hasMany(JobListingSkill::class)->orderBy('id');
    }

    public function scopeRows(): HasMany
    {
        return $this->hasMany(JobListingScope::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    public function savedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'saved_jobs');
    }

    // ---------------------------------------------------------------- query scopes

    /** Publicly visible: approved, not expired, owned by an active employer. */
    public function scopeLive(Builder $q): Builder
    {
        return $q->where('job_listings.status', 'approved')
            ->where(fn ($w) => $w->whereNull('job_listings.expires_at')->orWhere('job_listings.expires_at', '>', now()))
            ->whereHas('employer', fn ($e) => $e->where('status', 'active'));
    }

    public function scopeInScope(Builder $q, string $scope): Builder
    {
        return $q->whereExists(fn ($sub) => $sub->select(DB::raw(1))
            ->from('job_listing_scopes')
            ->whereColumn('job_listing_scopes.job_listing_id', 'job_listings.id')
            ->where('job_listing_scopes.scope', $scope));
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $q;
        }
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($term)).'%';

        return $q->where('job_listings.search_text', 'like', $like);
    }

    // ---------------------------------------------------------------- helpers

    /** @return list<string> */
    public function scopeKeys(): array
    {
        return $this->relationLoaded('scopeRows')
            ? $this->scopeRows->pluck('scope')->all()
            : $this->scopeRows()->pluck('scope')->all();
    }

    /** @param list<string> $scopes */
    public function syncScopes(array $scopes): void
    {
        $scopes = array_values(array_unique(array_intersect($scopes, self::SCOPES)));
        DB::table('job_listing_scopes')->where('job_listing_id', $this->id)->delete();
        if ($scopes) {
            DB::table('job_listing_scopes')->insert(array_map(
                fn ($s) => ['job_listing_id' => $this->id, 'scope' => $s],
                $scopes
            ));
        }
        $this->unsetRelation('scopeRows');
    }

    /** @param list<array<string,string>|string> $skills */
    public function syncSkills(array $skills): void
    {
        $this->skills()->delete();
        $seen = [];
        foreach ($skills as $skill) {
            $loc = Loc::make($skill);
            $key = JobListingSkill::normalize($loc->en ?: $loc->get());
            if ($loc->isEmpty() || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $this->skills()->create(['name' => $loc]);
        }
        $this->unsetRelation('skills');
    }

    public function refreshSearchText(): void
    {
        $this->loadMissing(['skills', 'employer.employerProfile', 'category']);
        $parts = [
            $this->title->en, $this->title->hi,
            $this->city->en, $this->city->hi, $this->state->en, $this->state->hi,
            $this->employerName()->en, $this->employerName()->hi,
            $this->category?->name->en, $this->category?->name->hi,
            $this->countryName()->en, $this->countryName()->hi,
            $this->reference,
        ];
        foreach ($this->skills as $skill) {
            $parts[] = $skill->name->en;
            $parts[] = $skill->name->hi;
        }
        $this->forceFill(['search_text' => mb_strtolower(implode(' ', array_filter($parts)))])->saveQuietly();
    }

    public function employerName(): Loc
    {
        return $this->employer?->employerProfile?->organization_name ?? Loc::same($this->employer?->name ?? '');
    }

    public function countryName(): Loc
    {
        $c = config('mdjob.countries.'.$this->country_code);

        return $c ? Loc::make($c) : Loc::same((string) $this->country_code);
    }

    public function isVerifiedEmployer(): bool
    {
        return $this->employer?->employerProfile?->verification_status === 'verified';
    }

    public function isLive(): bool
    {
        return $this->status === 'approved'
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && $this->employer?->status === 'active';
    }

    public function telHref(): string
    {
        return 'tel:'.preg_replace('/[^0-9+]/', '', (string) $this->contact_phone);
    }
}
