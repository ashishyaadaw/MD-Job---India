@php
    $loc = fn (string $field, string $lang) => old($field.'.'.$lang, $job->{$field}?->has($lang) ? $job->{$field}->get($lang) : '');
    $skillsValue = old('skills', $job->exists ? $job->skills->map(fn ($s) => $s->name->get())->implode(', ') : '');
@endphp
<x-layouts.app :title="$job->exists ? __('ui.edit') : __('portal.newJob')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="$job->exists ? __('ui.edit').' · '.$job->reference : __('portal.newJob')" :back="route('employer.dashboard')" />

        <form method="POST" action="{{ $job->exists ? route('employer.jobs.update', $job) : route('employer.jobs.store') }}" class="space-y-4 px-4"
              x-data="{ country: @js(old('country_code', $job->country_code)), mode: @js(old('apply_mode', $job->apply_mode)) }">
            @csrf
            @if ($job->exists) @method('PUT') @endif

            @if ($errors->any())
                <x-alert tone="danger">{{ __('portal.fixErrors') }}</x-alert>
            @endif
            @if ($job->status === 'approved')
                <x-alert tone="brand" icon="info">{{ __('portal.materialEditNote') }}</x-alert>
            @endif

            <section class="space-y-3 rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('portal.basics') }}</h2>
                <p class="muted text-[12px]">{{ __('portal.bilingualHint') }}</p>
                <x-bilingual-input name="title" :label="__('portal.jobTitle')" :en="$loc('title', 'en')" :hi="$loc('title', 'hi')" maxlength="160" required />
                <x-bilingual-input name="description" :label="__('portal.jobDescription')" :en="$loc('description', 'en')" :hi="$loc('description', 'hi')" maxlength="5000" textarea required />
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field :label="__('portal.category')" name="category_id">
                        <select id="category_id" name="category_id" required class="input">
                            <option value="">—</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c->id }}" @selected((int) old('category_id', $job->category_id) === $c->id)>{{ $c->icon }} {{ $c->name }}</option>
                            @endforeach
                        </select>
                    </x-field>
                    <x-field :label="__('portal.employmentType')" name="employment_type">
                        <select id="employment_type" name="employment_type" class="input">
                            @foreach (\App\Models\JobListing::EMPLOYMENT_TYPES as $t)
                                <option value="{{ $t }}" @selected(old('employment_type', $job->employment_type) === $t)>{{ __('portal.type_'.$t) }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
                <x-field :label="__('ui.skills')" name="skills" :hint="__('portal.skillsHint')"><input id="skills" name="skills" value="{{ $skillsValue }}" maxlength="1000" class="input"></x-field>
            </section>

            <section class="space-y-3 rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('portal.location') }}</h2>
                <x-field :label="__('portal.country')" name="country_code">
                    <select id="country_code" name="country_code" x-model="country" class="input">
                        @foreach ($countries as $code => $c)
                            <option value="{{ $code }}">{{ $c['flag'] }} {{ $c[app()->getLocale()] ?? $c['en'] }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-bilingual-input name="city" :label="__('ui.city')" :en="$loc('city', 'en')" :hi="$loc('city', 'hi')" maxlength="160" required />
                <x-bilingual-input name="state" :label="__('portal.stateRegion')" :en="$loc('state', 'en')" :hi="$loc('state', 'hi')" maxlength="160" />
                <div x-show="country === 'IN'" class="space-y-3">
                    <fieldset>
                        <legend class="muted mb-1.5 text-[12px] font-semibold uppercase tracking-wide">{{ __('portal.whereShown') }}</legend>
                        <div class="flex flex-wrap gap-3 text-[13px]">
                            @foreach (['local' => 'ui.scopeLocal', 'national' => 'ui.scopeNational'] as $s => $label)
                                <label class="flex items-center gap-2"><input type="checkbox" name="scopes[]" value="{{ $s }}" @checked(in_array($s, old('scopes', $scopes), true)) class="rounded"> {{ __($label) }}</label>
                            @endforeach
                        </div>
                        @error('scopes')<p class="mt-1 text-[12.5px] font-semibold text-red-600">{{ $message }}</p>@enderror
                    </fieldset>
                    <x-field :label="__('portal.distanceKm')" name="distance_km" :hint="__('ui.distanceNote')"><input id="distance_km" name="distance_km" type="number" step="0.1" min="0" value="{{ old('distance_km', $job->distance_km) }}" class="input"></x-field>
                </div>
                <p x-show="country !== 'IN'" x-cloak class="muted text-[12px]">{{ __('portal.abroadNote') }}</p>
            </section>

            <section class="space-y-3 rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('portal.payAndRequirements') }}</h2>
                <x-bilingual-input name="salary_label" :label="__('portal.salaryLabel')" :en="$loc('salary_label', 'en')" :hi="$loc('salary_label', 'hi')" maxlength="160" required />
                <div class="grid gap-3 sm:grid-cols-2" x-show="country === 'IN'">
                    <x-field :label="__('portal.salaryMin')" name="salary_min_monthly"><input id="salary_min_monthly" name="salary_min_monthly" type="number" min="0" value="{{ old('salary_min_monthly', $job->salary_min_monthly) }}" class="input"></x-field>
                    <x-field :label="__('portal.salaryMax')" name="salary_max_monthly"><input id="salary_max_monthly" name="salary_max_monthly" type="number" min="0" value="{{ old('salary_max_monthly', $job->salary_max_monthly) }}" class="input"></x-field>
                </div>
                <x-bilingual-input name="qualification" :label="__('ui.qualification')" :en="$loc('qualification', 'en')" :hi="$loc('qualification', 'hi')" maxlength="160" />
                <x-bilingual-input name="experience" :label="__('ui.experience')" :en="$loc('experience', 'en')" :hi="$loc('experience', 'hi')" maxlength="160" />
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field :label="__('portal.vacancies')" name="vacancies"><input id="vacancies" name="vacancies" type="number" min="1" max="10000" value="{{ old('vacancies', $job->vacancies) }}" required class="input"></x-field>
                    <x-field :label="__('portal.expiresAt')" name="expires_at" :hint="__('portal.expiresHint')"><input id="expires_at" name="expires_at" type="date" value="{{ old('expires_at', $job->expires_at?->timezone(config('app.display_timezone'))->format('Y-m-d')) }}" class="input"></x-field>
                </div>
                <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="fresher_friendly" value="1" @checked(old('fresher_friendly', $job->fresher_friendly)) class="rounded"> {{ __('portal.fresherFriendly') }}</label>
            </section>

            <section class="space-y-3 rounded-3xl border surface p-4">
                <h2 class="text-[15px] font-bold">{{ __('portal.howToApply') }}</h2>
                <div class="grid gap-2 sm:grid-cols-3">
                    @foreach (['online' => 'ui.applyOnline', 'walkin' => 'portal.mode_walkin', 'centre' => 'ui.viaCenter'] as $m => $label)
                        <label class="flex cursor-pointer items-center gap-2 rounded-xl border px-3 py-2.5 text-[13px] font-semibold" x-bind:class="mode === '{{ $m }}' ? 'border-brand-600 bg-brand-500/8' : ''">
                            <input type="radio" name="apply_mode" value="{{ $m }}" x-model="mode"> {{ __($label) }}
                        </label>
                    @endforeach
                </div>
                <div x-show="mode === 'walkin'" x-cloak>
                    <x-field :label="__('ui.walkinDetails')" name="walkin_details"><textarea id="walkin_details" name="walkin_details" rows="2" maxlength="500" class="input">{{ old('walkin_details', $job->walkin_details) }}</textarea></x-field>
                </div>
                <div x-show="mode === 'centre'" x-cloak>
                    <x-field :label="__('portal.jobCentre')" name="job_centre_id">
                        <select id="job_centre_id" name="job_centre_id" class="input">
                            <option value="">—</option>
                            @foreach ($centres as $c)
                                <option value="{{ $c->id }}" @selected((int) old('job_centre_id', $job->job_centre_id) === $c->id)>{{ $c->name }} · {{ $c->city }}</option>
                            @endforeach
                        </select>
                    </x-field>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field :label="__('portal.contactPhone')" name="contact_phone"><input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $job->contact_phone) }}" maxlength="30" class="input"></x-field>
                    <x-field :label="__('portal.contactEmail')" name="contact_email"><input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $job->contact_email) }}" maxlength="191" class="input"></x-field>
                </div>
                <p class="muted text-[12px]">{{ __('portal.contactVisibility') }}</p>
            </section>

            <x-alert tone="saffron" icon="shield">{{ $requiresReview ? __('portal.reviewNote') : __('portal.noReviewNote') }}</x-alert>

            <div class="flex gap-2">
                <x-button type="submit" name="action" value="draft" variant="outline">{{ __('portal.saveDraft') }}</x-button>
                <x-button type="submit" name="action" value="submit" full>{{ $requiresReview ? __('portal.submitForReview') : __('portal.publishJob') }}</x-button>
            </div>
        </form>
    </div>
</x-layouts.app>
