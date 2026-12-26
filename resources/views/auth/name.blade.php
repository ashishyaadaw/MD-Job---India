<x-layouts.app :title="__('auth.name_step_title')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('auth.name_step_title') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ __('auth.name_step_intro', ['phone' => $maskedPhone]) }}</p>

            <form method="POST" action="{{ route('login.name.store') }}" class="mt-4 space-y-4">
                @csrf
                <fieldset x-data="{ role: @js($role) }">
                    <legend class="muted mb-2 text-[12px] font-bold uppercase tracking-wide">{{ __('auth.name_step_role') }}</legend>
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach (['seeker' => ['jobSeeker', 'jobSeekerDesc', 'user'], 'employer' => ['employer', 'employerDesc', 'building']] as $key => [$label, $desc, $icon])
                            <label class="flex cursor-pointer items-start gap-2.5 rounded-2xl border p-3.5 text-left transition"
                                   x-bind:class="role === '{{ $key }}' ? 'border-brand-600 bg-brand-500/8' : 'hover:border-brand-400'">
                                <input type="radio" name="role" value="{{ $key }}" x-model="role" @checked($role === $key) class="sr-only">
                                <x-icon :name="$icon" :size="19" class="mt-0.5 shrink-0" />
                                <span>
                                    <span class="block text-[13.5px] font-bold">{{ __('ui.'.$label) }}</span>
                                    <span class="muted mt-0.5 block text-[11.5px] leading-snug">{{ __('ui.'.$desc) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('role')<p class="mt-1 text-[12.5px] font-semibold text-red-600">{{ $message }}</p>@enderror
                    <p class="muted mt-2 text-[12px]" x-text="role === 'employer' ? @js(__('auth.name_step_note_employer')) : @js(__('auth.name_step_note'))">{{ $role === 'employer' ? __('auth.name_step_note_employer') : __('auth.name_step_note') }}</p>
                </fieldset>
                <x-field :label="__('ui.yourName')" name="name">
                    <input id="name" name="name" autocomplete="name" value="{{ old('name') }}" required minlength="2" maxlength="120" class="input" autofocus>
                </x-field>
                <x-button type="submit" full>{{ __('auth.send_code') }}</x-button>
            </form>

            <div class="mt-4 flex items-center justify-between text-[12.5px]">
                <a href="{{ route('login') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.change_number') }}</a>
                <a href="{{ route('login', ['method' => 'password']) }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.have_account_login') }}</a>
            </div>
        </div>
    </div>
</x-layouts.app>
