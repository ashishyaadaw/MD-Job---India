{{-- Shared employer organisation fields (onboarding + upgrade). --}}
<div class="space-y-3">
    <x-field :label="__('auth.employer_org')" name="organization_name"><input id="organization_name" name="organization_name" value="{{ old('organization_name') }}" maxlength="160" class="input"></x-field>
    <div class="grid gap-3 sm:grid-cols-2">
        <x-field :label="__('auth.employer_contact_person')" name="contact_person"><input id="contact_person" name="contact_person" value="{{ old('contact_person') }}" maxlength="120" class="input"></x-field>
        <x-field :label="__('auth.employer_contact_phone')" name="contact_phone"><input id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', auth()->user()?->phone) }}" maxlength="20" class="input"></x-field>
        <x-field :label="__('auth.employer_contact_email')" name="contact_email"><input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', auth()->user()?->email) }}" maxlength="191" class="input"></x-field>
        <x-field :label="__('auth.employer_state')" name="state"><input id="state" name="state" value="{{ old('state') }}" maxlength="80" class="input"></x-field>
    </div>
    <x-field :label="__('auth.employer_address')" name="address"><input id="address" name="address" value="{{ old('address') }}" maxlength="255" class="input"></x-field>
    <x-field :label="__('auth.employer_website')" name="website"><input id="website" name="website" type="url" value="{{ old('website') }}" maxlength="255" placeholder="https://" class="input"></x-field>
    <div class="grid gap-3 sm:grid-cols-2">
        <x-field :label="__('ui.licenceIdOptional')" name="licence_number"><input id="licence_number" name="licence_number" value="{{ old('licence_number') }}" maxlength="80" class="input"></x-field>
        <x-field :label="__('auth.employer_registration')" name="registration_number"><input id="registration_number" name="registration_number" value="{{ old('registration_number') }}" maxlength="80" class="input"></x-field>
    </div>
    <x-alert tone="brand" icon="shield">{{ __('auth.licence_never_verifies') }}</x-alert>
</div>
