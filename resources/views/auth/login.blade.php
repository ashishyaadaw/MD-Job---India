@php
    $tabLabels = [
        'quick' => __('auth.tab_quick'),
        'otp' => __('auth.tab_otp'),
        'password' => __('auth.tab_password'),
    ];
    // Keep the tab of the form that failed validation open after the redirect.
    $active = match (true) {
        $errors->has('name') || old('mode') === 'quick' => 'quick',
        $errors->has('login') || $errors->has('email') || $errors->has('password') => 'password',
        $errors->has('phone') => old('mode') === 'quick' ? 'quick' : 'otp',
        default => $tab,
    };
    $active = in_array($active, $tabs, true) ? $active : $tab;
@endphp
<x-layouts.app :title="__('ui.signIn')">
    <div class="animate-fade-up px-4 py-6" x-data="{ tab: @js($active) }">
        <div class="rounded-3xl border surface p-5">
            <h1 class="text-[18px] font-extrabold">{{ __('ui.signInRequired') }}</h1>
            <p class="muted mt-1 text-[13px]">{{ $reason ? __('ui.'.$reason) : __('ui.guestProfileDesc') }}</p>

            @if ($tabs === [])
                <x-alert tone="danger" class="mt-4">{{ __('auth.no_methods') }}</x-alert>
            @endif

            @if (count($tabs) > 1)
                <div class="mt-4 grid gap-1 rounded-xl border p-1 text-[12.5px] font-bold" style="grid-template-columns: repeat({{ count($tabs) }}, minmax(0, 1fr))" role="tablist">
                    @foreach ($tabs as $key)
                        <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}"
                                x-on:click="tab = '{{ $key }}'" x-bind:aria-selected="tab === '{{ $key }}'"
                                class="rounded-lg px-2 py-2 leading-tight transition" x-bind:class="tab === '{{ $key }}' ? 'bg-brand-600 text-white' : 'muted'">{{ $tabLabels[$key] }}</button>
                    @endforeach
                </div>
            @endif

            @if (in_array('quick', $tabs, true))
                {{-- Quick start: name + mobile → OTP → job-seeker account, no further setup. --}}
                <form method="POST" action="{{ route('login.otp.send') }}" id="panel-quick" role="tabpanel" aria-labelledby="tab-quick"
                      class="mt-4 space-y-4" x-show="tab === 'quick'" @if ($active !== 'quick') x-cloak @endif>
                    @csrf
                    <input type="hidden" name="mode" value="quick">
                    <p class="muted text-[12.5px]">{{ __('auth.quick_intro') }}</p>
                    <x-field :label="__('ui.yourName')" name="name">
                        <input id="quick-name" name="name" autocomplete="name" value="{{ old('mode') === 'quick' ? old('name') : '' }}" required minlength="2" maxlength="120" class="input">
                    </x-field>
                    <x-field :label="__('ui.mobileNumber')" name="phone">
                        <input id="quick-phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('mode') === 'quick' ? old('phone') : '' }}" placeholder="+91" required maxlength="20" class="input">
                    </x-field>
                    <x-button type="submit" full>{{ __('auth.quick_submit') }}</x-button>
                    <p class="muted text-center text-[12px]">{{ __('auth.quick_employer_hint') }}</p>
                </form>
            @endif

            @if (in_array('otp', $tabs, true))
                <form method="POST" action="{{ route('login.otp.send') }}" id="panel-otp" role="tabpanel" aria-labelledby="tab-otp"
                      class="mt-4 space-y-4" x-show="tab === 'otp'" @if ($active !== 'otp') x-cloak @endif>
                    @csrf
                    <input type="hidden" name="mode" value="otp">
                    <p class="muted text-[12.5px]">{{ __('auth.phone_intro') }}</p>
                    <x-field :label="__('ui.mobileNumber')" name="phone">
                        <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" value="{{ old('mode') === 'otp' ? old('phone') : '' }}" placeholder="+91" required maxlength="20" class="input">
                    </x-field>
                    <x-button type="submit" full>{{ __('auth.send_code') }}</x-button>
                </form>
            @endif

            @if (in_array('password', $tabs, true))
                <form method="POST" action="{{ route('login.email') }}" id="panel-password" role="tabpanel" aria-labelledby="tab-password"
                      class="mt-4 space-y-4" x-show="tab === 'password'" @if ($active !== 'password') x-cloak @endif>
                    @csrf
                    <x-field :label="$emailEnabled ? __('auth.phone_or_email') : __('ui.mobileNumber')" name="login">
                        <input id="login" name="login" type="text" autocomplete="username" value="{{ old('login', old('email')) }}" required maxlength="191" class="input"
                               @if (! $emailEnabled) inputmode="tel" placeholder="+91" @endif>
                    </x-field>
                    @error('email')<p class="-mt-2 text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
                    <x-field :label="__('auth.password_label')" name="password">
                        <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
                    </x-field>
                    <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="remember" value="1" class="rounded"> {{ __('auth.remember') }}</label>
                    <x-button type="submit" full>{{ __('auth.sign_in') }}</x-button>
                    <div class="flex flex-wrap items-center justify-between gap-2 text-[12.5px]">
                        @if ($emailEnabled)
                            <a href="{{ route('password.request') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.forgot') }}</a>
                            <a href="{{ route('register') }}" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.register') }}</a>
                        @endif
                    </div>
                    @if ($phoneEnabled)
                        <p class="muted text-[12px]">{{ __('auth.password_phone_hint') }}
                            <button type="button" x-on:click="tab = 'otp'" class="font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.tab_otp') }}</button>
                        </p>
                    @endif
                </form>
            @endif
        </div>
        <p class="muted mt-4 text-center text-[12px]">
            <a href="{{ route('home') }}" class="underline">{{ __('ui.maybeLater') }}</a>
        </p>
    </div>
</x-layouts.app>
