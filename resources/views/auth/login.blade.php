@php
    // A failed password attempt redirects back here: keep the password form open.
    if ($passwordEnabled && ($errors->has('login') || $errors->has('email') || $errors->has('password'))) {
        $mode = 'password';
    }
@endphp
<x-layouts.app :title="__('ui.signIn')">
    <div class="animate-fade-up px-4 py-6">
        <div class="rounded-3xl border surface p-5">
            @if ($mode === null)
                <h1 class="text-[18px] font-extrabold">{{ __('ui.signInRequired') }}</h1>
                <x-alert tone="danger" class="mt-4">{{ __('auth.no_methods') }}</x-alert>
            @elseif ($mode === 'phone')
                {{-- Step 1: mobile number. Registered → code is sent; new → asked for a name next. --}}
                <h1 class="text-[18px] font-extrabold">{{ __('auth.phone_step_title') }}</h1>
                <p class="muted mt-1 text-[13px]">{{ $reason ? __('ui.'.$reason) : __('auth.phone_step_intro') }}</p>

                <form method="POST" action="{{ route('login.phone') }}" class="mt-4 space-y-4">
                    @csrf
                    <x-field :label="__('ui.mobileNumber')" name="phone">
                        <div class="flex items-stretch overflow-hidden rounded-xl border focus-within:border-brand-500 focus-within:ring-2 focus-within:ring-brand-500/15">
                            <span class="page-bg grid place-items-center border-r px-3 text-[14px] font-semibold">+91</span>
                            <input id="phone" name="phone" type="tel" inputmode="numeric" autocomplete="tel-national" value="{{ old('phone') }}"
                                   placeholder="98XXXXXXXX" required maxlength="20" autofocus
                                   class="min-w-0 flex-1 bg-transparent px-3 py-2.5 text-[15px] tracking-wide outline-none">
                        </div>
                    </x-field>
                    <x-button type="submit" full>{{ __('auth.continue') }}</x-button>
                </form>

                @if ($passwordEnabled)
                    <div class="my-4 flex items-center gap-3 text-[11.5px] font-semibold uppercase tracking-wide muted">
                        <span class="h-px flex-1 bg-current opacity-20"></span>{{ __('auth.or') }}<span class="h-px flex-1 bg-current opacity-20"></span>
                    </div>
                    <x-button variant="outline" full :href="route('login', ['method' => 'password'])">
                        <x-icon name="lock" :size="16" /> {{ __('auth.have_account_login') }}
                    </x-button>
                @endif
            @else
                {{-- Password: mobile number or email. --}}
                <h1 class="text-[18px] font-extrabold">{{ __('auth.password_title') }}</h1>
                <p class="muted mt-1 text-[13px]">{{ __('auth.password_intro') }}</p>

                <form method="POST" action="{{ route('login.email') }}" class="mt-4 space-y-4">
                    @csrf
                    <x-field :label="$emailEnabled ? __('auth.phone_or_email') : __('ui.mobileNumber')" name="login">
                        <input id="login" name="login" type="text" autocomplete="username" value="{{ old('login', old('email')) }}" required maxlength="191" class="input" autofocus
                               @if (! $emailEnabled) inputmode="tel" placeholder="+91" @endif>
                    </x-field>
                    @error('email')<p class="-mt-2 text-[12.5px] font-semibold text-red-600" role="alert">{{ $message }}</p>@enderror
                    <x-field :label="__('auth.password_label')" name="password">
                        <input id="password" name="password" type="password" autocomplete="current-password" required class="input">
                    </x-field>
                    <label class="flex items-center gap-2 text-[13px]"><input type="checkbox" name="remember" value="1" class="rounded"> {{ __('auth.remember') }}</label>
                    <x-button type="submit" full>{{ __('auth.sign_in') }}</x-button>
                    @if ($emailEnabled)
                        <a href="{{ route('password.request') }}" class="block text-[12.5px] font-semibold text-brand-600 dark:text-brand-300">{{ __('auth.forgot') }}</a>
                    @endif
                </form>

                @if ($phoneEnabled)
                    <div class="my-4 flex items-center gap-3 text-[11.5px] font-semibold uppercase tracking-wide muted">
                        <span class="h-px flex-1 bg-current opacity-20"></span>{{ __('auth.or') }}<span class="h-px flex-1 bg-current opacity-20"></span>
                    </div>
                    <x-button variant="outline" full :href="route('login')">
                        <x-icon name="phone" :size="16" /> {{ __('auth.login_with_otp') }}
                    </x-button>
                    <p class="muted mt-3 text-center text-[12px]">{{ __('auth.no_password_hint') }}</p>
                @endif
            @endif
        </div>
        <p class="muted mt-4 text-center text-[12px]">
            <a href="{{ route('home') }}" class="underline">{{ __('ui.maybeLater') }}</a>
        </p>
    </div>
</x-layouts.app>
