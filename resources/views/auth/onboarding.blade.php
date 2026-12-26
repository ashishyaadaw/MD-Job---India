<x-layouts.app :title="__('auth.onboarding_title')">
    <div class="animate-fade-up px-4 py-6">
        <form method="POST" action="{{ route('onboarding.store') }}" class="space-y-4 rounded-3xl border surface p-5"
              x-data="{ role: @js(old('role', request('role') === 'employer' || ($reason['type'] ?? null) === 'compose_post' ? 'employer' : 'seeker')) }">
            @csrf
            <div>
                <h1 class="text-[18px] font-extrabold">{{ __('auth.onboarding_title') }}</h1>
                <p class="muted mt-1 text-[13px]">{{ __('auth.onboarding_intro') }}</p>
            </div>

            <fieldset>
                <legend class="muted mb-2 text-[12px] font-bold uppercase tracking-wide">{{ __('ui.continueAs') }}</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (['seeker' => ['jobSeeker', 'jobSeekerDesc', 'user'], 'employer' => ['employer', 'employerDesc', 'building']] as $key => [$label, $desc, $icon])
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl border p-3.5 text-left transition"
                               x-bind:class="role === '{{ $key }}' ? 'border-brand-600 bg-brand-500/8' : 'hover:border-brand-400'">
                            <input type="radio" name="role" value="{{ $key }}" x-model="role" class="sr-only">
                            <x-icon :name="$icon" :size="19" class="mt-0.5 shrink-0" />
                            <span>
                                <span class="block text-[13.5px] font-bold">{{ __('ui.'.$label) }}</span>
                                <span class="muted mt-0.5 block text-[11.5px] leading-snug">{{ __('ui.'.$desc) }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="mt-1 text-[12.5px] font-semibold text-red-600">{{ $message }}</p>@enderror
            </fieldset>

            <x-field :label="__('ui.yourName')" name="name"><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="120" autocomplete="name" class="input"></x-field>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-field :label="__('ui.city')" name="city"><input id="city" name="city" value="{{ old('city') }}" maxlength="80" class="input"></x-field>
                <x-field :label="__('ui.headline')" name="headline" x-show="role === 'seeker'"><input id="headline" name="headline" value="{{ old('headline') }}" maxlength="160" class="input"></x-field>
            </div>

            <div x-show="role === 'employer'" x-cloak>
                @include('auth._employer-fields')
            </div>

            <x-button type="submit" full>{{ __('ui.createAccount') }}</x-button>
        </form>
    </div>
</x-layouts.app>
