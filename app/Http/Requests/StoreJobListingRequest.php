<?php

namespace App\Http\Requests;

use App\Models\JobListing;
use App\Support\Loc;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Employer job form. Bilingual fields arrive as name[en] / name[hi]; at least
 * one language is required for the core fields. Scopes are derived from the
 * form, not trusted from the client: abroad → country; centre → centre;
 * otherwise the employer picks local and/or national.
 */
class StoreJobListingRequest extends FormRequest
{
    private const LOC_REQUIRED = ['title', 'description', 'city', 'salary_label'];

    private const LOC_OPTIONAL = ['state', 'qualification', 'experience'];

    public function authorize(): bool
    {
        $job = $this->route('job');

        return $job instanceof JobListing
            ? $this->user()->can('update', $job)
            : $this->user()->can('create', JobListing::class);
    }

    public function rules(): array
    {
        $rules = [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('is_active', true)],
            'employment_type' => ['required', Rule::in(JobListing::EMPLOYMENT_TYPES)],
            'country_code' => ['required', Rule::in(array_keys(config('mdjob.countries')))],
            'distance_km' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'salary_min_monthly' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'salary_max_monthly' => ['nullable', 'integer', 'min:0', 'max:10000000', 'gte:salary_min_monthly'],
            'vacancies' => ['required', 'integer', 'min:1', 'max:10000'],
            'fresher_friendly' => ['nullable', 'boolean'],
            'apply_mode' => ['required', Rule::in(JobListing::APPLY_MODES)],
            'job_centre_id' => ['nullable', 'required_if:apply_mode,centre', 'integer', Rule::exists('job_centres', 'id')->where('is_published', true)],
            'contact_phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{6,30}$/'],
            'contact_email' => ['nullable', 'email:rfc', 'max:191'],
            'walkin_details' => ['nullable', 'required_if:apply_mode,walkin', 'string', 'max:500'],
            'expires_at' => ['nullable', 'date', 'after:today', 'before:+1 year'],
            'skills' => ['nullable', 'string', 'max:1000'],
            'scopes' => ['nullable', 'array'],
            'scopes.*' => [Rule::in(['local', 'national'])],
            'action' => ['required', Rule::in(['draft', 'submit'])],
        ];
        foreach ([...self::LOC_REQUIRED, ...self::LOC_OPTIONAL] as $field) {
            $max = $field === 'description' ? 5000 : 160;
            $rules[$field] = ['nullable', 'array:en,hi'];
            $rules[$field.'.en'] = ['nullable', 'string', 'max:'.$max];
            $rules[$field.'.hi'] = ['nullable', 'string', 'max:'.$max];
        }

        return $rules;
    }

    public function after(): array
    {
        return [function (Validator $v) {
            foreach (self::LOC_REQUIRED as $field) {
                if (Loc::make((array) $this->input($field, []))->isEmpty()) {
                    $v->errors()->add($field, __('validation.required', ['attribute' => $this->attributes()[$field] ?? $field]));
                }
            }
            if ($this->input('country_code') === 'IN' && $this->input('apply_mode') !== 'centre' && empty($this->input('scopes'))) {
                $v->errors()->add('scopes', __('portal.chooseScope'));
            }
            if (! $this->input('contact_phone') && ! $this->input('contact_email') && $this->input('apply_mode') !== 'centre') {
                $v->errors()->add('contact_phone', __('portal.contactRequired'));
            }
        }];
    }

    /** @return array<string,mixed> attributes for JobListing::fill() */
    public function listingData(): array
    {
        $data = $this->safe()->only([
            'category_id', 'employment_type', 'country_code', 'distance_km', 'salary_min_monthly',
            'salary_max_monthly', 'vacancies', 'apply_mode', 'contact_phone', 'contact_email', 'walkin_details', 'expires_at',
        ]);
        foreach ([...self::LOC_REQUIRED, ...self::LOC_OPTIONAL] as $field) {
            $data[$field] = Loc::make((array) $this->input($field, []));
        }
        $data['fresher_friendly'] = $this->boolean('fresher_friendly');
        $data['job_centre_id'] = $data['apply_mode'] === 'centre' ? (int) $this->input('job_centre_id') : null;
        if ($data['apply_mode'] !== 'walkin') {
            $data['walkin_details'] = null;
        }
        if ($data['country_code'] !== 'IN') {
            // Salary sort is INR-monthly only; foreign-currency salaries keep only their label.
            $data['salary_min_monthly'] = null;
            $data['salary_max_monthly'] = null;
            $data['distance_km'] = null;
        }
        $data['expires_at'] = ($data['expires_at'] ?? null)
            ? Carbon::parse($data['expires_at'], config('app.display_timezone'))->endOfDay()->utc()
            : now()->addDays((int) config('mdjob.moderation.default_job_lifetime_days'));

        return $data;
    }

    /** @return list<string> */
    public function listingScopes(): array
    {
        if ($this->input('country_code') !== 'IN') {
            return ['country'];
        }
        $scopes = array_values(array_intersect((array) $this->input('scopes', []), ['local', 'national']));
        if ($this->input('apply_mode') === 'centre') {
            $scopes[] = 'centre';
        }

        return $scopes;
    }

    /** @return list<string> */
    public function listingSkills(): array
    {
        return collect(preg_split('/[,\n]/u', (string) $this->input('skills')))
            ->map(fn ($s) => trim($s))->filter(fn ($s) => $s !== '' && mb_strlen($s) <= 60)
            ->unique(fn ($s) => mb_strtolower($s))->take(20)->values()->all();
    }

    public function submits(): bool
    {
        return $this->input('action') === 'submit';
    }

    public function attributes(): array
    {
        return [
            'title' => __('portal.jobTitle'),
            'description' => __('portal.jobDescription'),
            'city' => __('ui.city'),
            'salary_label' => __('portal.salaryLabel'),
            'category_id' => __('portal.category'),
            'employment_type' => __('portal.employmentType'),
            'job_centre_id' => __('portal.jobCentre'),
            'walkin_details' => __('ui.walkinDetails'),
            'vacancies' => __('portal.vacancies'),
            'expires_at' => __('portal.expiresAt'),
        ];
    }
}
