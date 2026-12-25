<x-layouts.app :title="__('auth.upgrade_employer_title')">
    <div class="animate-fade-up px-4 py-6">
        <form method="POST" action="{{ route('onboarding.employer.store') }}" class="space-y-4 rounded-3xl border surface p-5">
            @csrf
            <div>
                <h1 class="text-[18px] font-extrabold">{{ __('auth.upgrade_employer_title') }}</h1>
                <p class="muted mt-1 text-[13px]">{{ __('auth.upgrade_employer_intro') }}</p>
            </div>
            <x-field :label="__('ui.yourName')" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" class="input"></x-field>
            <x-field :label="__('ui.city')" name="city"><input id="city" name="city" value="{{ old('city', $user->seekerProfile?->city) }}" maxlength="80" class="input"></x-field>
            @include('auth._employer-fields')
            <x-button type="submit" full>{{ __('ui.switchToEmployer') }}</x-button>
        </form>
    </div>
</x-layouts.app>
