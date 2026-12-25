@php $loc = fn ($lang) => old('organization_name.'.$lang, $profile->organization_name->has($lang) ? $profile->organization_name->get($lang) : ''); @endphp
<x-layouts.app :title="__('ui.accountSettings')">
    <div class="animate-fade-up pb-10">
        <x-page-header :title="__('portal.organisationProfile')" :back="route('employer.dashboard')" />
        <div class="space-y-4 px-4">
            <form method="POST" action="{{ route('employer.profile.update') }}" class="space-y-3 rounded-3xl border surface p-4">
                @csrf @method('PUT')
                <x-bilingual-input name="organization_name" :label="__('auth.employer_org')" :en="$loc('en')" :hi="$loc('hi')" maxlength="160" required />
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-field :label="__('auth.employer_contact_person')" name="contact_person"><input id="contact_person" name="contact_person" value="{{ old('contact_person', $profile->contact_person) }}" maxlength="120" class="input"></x-field>
                    <x-field :label="__('auth.employer_contact_phone')" name="contact_phone"><input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $profile->contact_phone) }}" required maxlength="20" class="input"></x-field>
                    <x-field :label="__('auth.employer_contact_email')" name="contact_email"><input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $profile->contact_email) }}" maxlength="191" class="input"></x-field>
                    <x-field :label="__('ui.city')" name="city"><input id="city" name="city" value="{{ old('city', $profile->city) }}" maxlength="80" class="input"></x-field>
                    <x-field :label="__('auth.employer_state')" name="state"><input id="state" name="state" value="{{ old('state', $profile->state) }}" maxlength="80" class="input"></x-field>
                    <x-field :label="__('auth.employer_website')" name="website"><input id="website" name="website" type="url" value="{{ old('website', $profile->website) }}" maxlength="255" class="input"></x-field>
                </div>
                <x-field :label="__('auth.employer_address')" name="address"><input id="address" name="address" value="{{ old('address', $profile->address) }}" maxlength="255" class="input"></x-field>
                @if ($profile->verification_status === 'verified')
                    <p class="muted text-[12px]">{{ __('portal.renameResetsVerification') }}</p>
                @endif
                <x-button type="submit">{{ __('portal.save') }}</x-button>
            </form>

            <section id="verification" class="space-y-3 rounded-3xl border surface p-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[15px] font-bold">{{ __('portal.verificationTitle') }}</h2>
                    <x-badge :tone="\App\Support\Tone::moderationStatus($profile->verification_status)">{{ __('portal.verification_'.$profile->verification_status) }}</x-badge>
                </div>
                <x-alert tone="brand" icon="shield">{{ __('auth.licence_never_verifies') }}</x-alert>
                @if ($profile->verification_status === 'verified')
                    <p class="text-[13px]">{{ __('portal.verifiedOn', ['date' => fmt_date($profile->verified_at)]) }}</p>
                @elseif ($submissions->firstWhere('status', 'pending'))
                    <p class="text-[13px]">{{ __('portal.verificationAlreadyPending') }}</p>
                @else
                    @if ($profile->verification_status === 'rejected' && $profile->verification_note)
                        <x-alert tone="danger">{{ $profile->verification_note }}</x-alert>
                    @endif
                    <form method="POST" action="{{ route('employer.verification.store') }}" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-field :label="__('ui.licenceIdOptional')" name="licence_number"><input id="licence_number" name="licence_number" value="{{ old('licence_number', $profile->licence_number) }}" maxlength="80" class="input"></x-field>
                            <x-field :label="__('auth.employer_registration')" name="registration_number"><input id="registration_number" name="registration_number" value="{{ old('registration_number', $profile->registration_number) }}" maxlength="80" class="input"></x-field>
                        </div>
                        <x-field :label="__('portal.verificationDocument')" name="document" :hint="__('portal.verificationDocumentHint')">
                            <input id="document" name="document" type="file" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="input">
                        </x-field>
                        <x-field :label="__('portal.notesForReviewer')" name="notes"><textarea id="notes" name="notes" rows="2" maxlength="1000" class="input">{{ old('notes') }}</textarea></x-field>
                        <x-button type="submit" variant="outline"><x-icon name="upload" :size="16" /> {{ __('portal.submitVerification') }}</x-button>
                    </form>
                @endif
                @if ($submissions->isNotEmpty())
                    <ul class="muted space-y-1 text-[12px]">
                        @foreach ($submissions as $s)
                            <li>{{ fmt_date($s->created_at) }} — {{ __('portal.submission_'.$s->status) }}@if ($s->review_note) · {{ $s->review_note }}@endif</li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <x-button variant="outline" :href="route('profile.edit')" full>{{ __('ui.accountSettings') }}</x-button>
        </div>
    </div>
</x-layouts.app>
